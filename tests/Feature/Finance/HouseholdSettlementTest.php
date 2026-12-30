<?php

namespace Tests\Feature\Finance;

use App\Enums\BankAccountType;
use App\Enums\OccurrenceStatus;
use App\Models\BankTransaction;
use App\Models\ExpenseOccurrence;
use App\Models\HouseholdSettlement;
use App\Models\PaymentEvent;
use App\Models\User;
use App\Services\Bank\BankCatalogService;
use App\Services\HouseholdService;
use App\Services\HouseholdSettlementService;
use App\Services\PaymentService;
use App\Support\Month;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesHousehold;
use Tests\Concerns\FakesPluggy;
use Tests\TestCase;

/**
 * The balance between the members and the settlement of a month: shares owed
 * in both directions are netted into one payment.
 */
class HouseholdSettlementTest extends TestCase
{
    use CreatesHousehold, FakesPluggy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Date::setTestNow('2026-12-30 12:00:00');
        // Bruno pays 80% of each bill, Letícia 20%.
        $this->createHousehold();
    }

    protected function tearDown(): void
    {
        Date::setTestNow();

        parent::tearDown();
    }

    /**
     * Bruno paid 100 (Letícia owes him 20); Letícia paid 50 (he owes her 40).
     *
     * @return array{ExpenseOccurrence, ExpenseOccurrence}
     */
    private function bothWays(): array
    {
        return [$this->createExpense($this->bruno, 10_000), $this->createExpense($this->leticia, 5_000)];
    }

    private function settle(User $actor, int $netCents, string $month = '2026-12'): void
    {
        app(HouseholdSettlementService::class)->settle($actor, Month::parse($month), $netCents);
    }

    public function test_the_dashboard_shows_each_member_the_balance_of_its_month(): void
    {
        $this->bothWays();

        foreach ([[$this->bruno, 'Letícia', 2_000], [$this->leticia, 'Bruno', -2_000]] as [$viewer, $partner, $net]) {
            $this->actingAs($viewer)
                ->get(route('dashboard', ['month' => '2026-12']))
                ->assertInertia(fn (Assert $page) => $page
                    ->where('balance.month', '2026-12')
                    ->where('balance.partner.first_name', $partner)
                    ->where('balance.net_cents', $net));
        }

        $this->actingAs($this->bruno)
            ->get(route('dashboard', ['month' => '2026-11']))
            ->assertInertia(fn (Assert $page) => $page->where('balance.month', '2026-11')->where('balance.count', 0));
    }

    public function test_what_each_owes_is_netted_into_one_balance(): void
    {
        $this->bothWays();

        $this->actingAs($this->bruno)
            ->get(route('expenses.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('balance.partner.first_name', 'Letícia')
                ->where('balance.owed_by_me_cents', 4_000)
                ->where('balance.owed_to_me_cents', 2_000)
                ->where('balance.net_cents', 2_000)
                ->where('balance.count', 2)
                ->where('balance.can_settle', true));

        $this->actingAs($this->leticia)
            ->get(route('expenses.index', ['status' => 'paid']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('balance.net_cents', -2_000)
                ->where('balance.can_settle', false));
    }

    public function test_settling_pays_both_sides_each_in_the_name_of_who_owed(): void
    {
        [$brunos, $leticias] = $this->bothWays();
        $variable = $this->createExpense($this->leticia, 0);
        $november = $this->createExpense($this->leticia, 1_000, Month::parse('2026-11'));

        $this->actingAs($this->bruno)
            ->post(route('expenses.settlements.store'), ['month' => '2026-12', 'net_cents' => 2_000])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $settlement = HouseholdSettlement::query()->sole();
        $this->assertSame(2_000, $settlement->amount_cents);
        $this->assertSame($this->bruno->id, $settlement->payer_user_id);
        $this->assertSame($this->leticia->id, $settlement->receiver_user_id);

        $this->assertTrue($brunos->refresh()->isPaid());
        $this->assertSame($this->leticia->id, $brunos->paid_by_user_id);
        $this->assertTrue($leticias->refresh()->isPaid());
        $this->assertSame($this->bruno->id, $leticias->paid_by_user_id);
        $this->assertSame('Acerto de 12/2026: Bruno pagou R$ 20,00 a Letícia', PaymentEvent::query()->where('expense_occurrence_id', $brunos->id)->value('reason'));

        $this->assertFalse($variable->fresh()->isPaid());
        $this->assertFalse($november->fresh()->isPaid());
        $this->assertDatabaseHas('audit_logs', ['action' => 'settlement.created', 'user_id' => $this->bruno->id]);

        $this->actingAs($this->leticia)
            ->get(route('expenses.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('balance.net_cents', 0)
                ->where('balance.count', 0)
                ->where('balance.can_settle', false)
                ->where('balance.awaiting_amount_count', 1)
                ->where('balance.earlier', [['month' => '2026-11', 'net_cents' => -800]])
                ->where('balance.settlements.0.amount_cents', 2_000)
                ->where('balance.settlements.0.count', 2)
                ->where('balance.settlements.0.paid_by_me', false)
                ->where('balance.settlements.0.can_undo', false)
                ->where('occurrences.data.0.settlement_proof.amount_cents', 2_000)
                ->where('occurrences.data.0.settlement_proof.member', null));
    }

    public function test_only_last_month_is_brought_up_as_left_open(): void
    {
        $this->createExpense($this->leticia, 10_000, Month::parse('2026-10'));
        $this->createExpense($this->leticia, 1_000, Month::parse('2026-11'));
        $this->createExpense($this->leticia, 2_000, Month::parse('2026-12'));

        $this->actingAs($this->bruno)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('balance.earlier', [['month' => '2026-11', 'net_cents' => 800]])
                ->has('upcoming', 2)
                ->where('upcoming.0.billing_month', '2026-11'));

        // The cut follows today, not the month on screen.
        $this->actingAs($this->bruno)
            ->get(route('expenses.index', ['month' => '2027-01']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('balance.earlier', [
                    ['month' => '2026-11', 'net_cents' => 800],
                    ['month' => '2026-12', 'net_cents' => 1_600],
                ]));

        // An old month still shows its own balance when opened.
        $this->actingAs($this->bruno)
            ->get(route('expenses.index', ['month' => '2026-10']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('balance.net_cents', 8_000)
                ->where('balance.earlier', []));
    }

    public function test_only_who_owes_the_difference_settles(): void
    {
        [$brunos] = $this->bothWays();

        $this->actingAs($this->leticia)
            ->post(route('expenses.settlements.store'), ['month' => '2026-12', 'net_cents' => -2_000])
            ->assertSessionHasErrors('settlement');

        $this->assertFalse($brunos->fresh()->isPaid());
        $this->assertSame(0, HouseholdSettlement::query()->count());
    }

    public function test_a_creator_cannot_settle_only_their_own_expenses(): void
    {
        $brunos = $this->createExpense($this->bruno, 10_000);

        $this->actingAs($this->bruno)
            ->post(route('expenses.settlements.store'), ['month' => '2026-12', 'net_cents' => -2_000])
            ->assertSessionHasErrors('settlement');

        $this->assertFalse($brunos->fresh()->isPaid());
    }

    public function test_a_balance_that_changed_is_not_settled(): void
    {
        $this->bothWays();
        $late = $this->createExpense($this->leticia, 1_000);

        $this->actingAs($this->bruno)
            ->post(route('expenses.settlements.store'), ['month' => '2026-12', 'net_cents' => 2_000])
            ->assertSessionHasErrors('settlement');

        $this->assertFalse($late->fresh()->isPaid());
        $this->assertSame(0, PaymentEvent::query()->count());
    }

    public function test_either_member_settles_an_even_month(): void
    {
        $brunos = $this->createExpense($this->bruno, 20_000);  // Letícia: 40,00
        $this->createExpense($this->leticia, 5_000);           // Bruno: 40,00

        $this->settle($this->leticia, 0);

        $this->assertTrue($brunos->fresh()->isPaid());
        $this->assertSame(0, HouseholdSettlement::query()->sole()->amount_cents);
    }

    public function test_expenses_already_paid_stay_out_of_the_balance(): void
    {
        [$brunos] = $this->bothWays();
        app(PaymentService::class)->confirm($brunos, $this->leticia);

        $this->settle($this->bruno, 4_000);

        $this->assertNull($brunos->fresh()->household_settlement_id);
    }

    public function test_only_who_registered_it_undoes_the_settlement_as_a_whole(): void
    {
        [$brunos, $leticias] = $this->bothWays();
        $this->settle($this->bruno, 2_000);
        $settlement = HouseholdSettlement::query()->sole();

        $this->actingAs($this->bruno)->delete(route('expenses.payment.destroy', $leticias), ['reason' => 'Engano'])->assertForbidden();
        $this->actingAs($this->leticia)->delete(route('expenses.payment.destroy', $brunos), ['reason' => 'Engano'])->assertForbidden();
        $this->actingAs($this->leticia)->delete(route('expenses.settlements.destroy', $settlement))->assertForbidden();
        $this->actingAs($this->createOutsider())->delete(route('expenses.settlements.destroy', $settlement))->assertNotFound();

        $this->actingAs($this->bruno)->delete(route('expenses.settlements.destroy', $settlement))->assertSessionHasNoErrors();

        foreach ([$brunos, $leticias] as $expense) {
            $expense->refresh();
            $this->assertSame(OccurrenceStatus::Pending, $expense->status);
            $this->assertNull($expense->paid_by_user_id);
            $this->assertNull($expense->household_settlement_id);
        }

        $this->assertSame(0, HouseholdSettlement::query()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'settlement.undone', 'user_id' => $this->bruno->id]);
    }

    public function test_the_balance_needs_a_household_of_two(): void
    {
        $this->bothWays();
        app(HouseholdService::class)->addMember($this->household, 'Carla Terceira', 'carla@example.test', 'password', 'pela', 100_000);

        $this->actingAs($this->bruno)
            ->get(route('expenses.index'))
            ->assertInertia(fn (Assert $page) => $page->where('balance', null));

        $this->actingAs($this->bruno)
            ->post(route('expenses.settlements.store'), ['month' => '2026-12', 'net_cents' => 2_000])
            ->assertSessionHasErrors('settlement');
    }

    private function pixFromBruno(float $amount): BankTransaction
    {
        $account = $this->createBankAccount($this->createBankConnection($this->leticia, 'item-leticia'), BankAccountType::Bank, 'acc-leticia');

        return $this->createBankTransaction($account, [
            'description' => 'Transferência Recebida|Bruno Brasolin',
            'amount' => $amount,
            'type' => 'CREDIT',
            'operationType' => 'PIX',
            'paymentData' => ['paymentMethod' => 'PIX', 'payer' => ['name' => 'Bruno Brasolin']],
        ]);
    }

    public function test_the_transfer_of_a_settled_month_is_linked_without_paying_again(): void
    {
        $this->configurePluggy();
        [$brunos, $leticias] = $this->bothWays();
        $this->settle($this->bruno, 2_000);
        // Registered after the settlement: it does not get in the way.
        $late = $this->createExpense($this->leticia, 1_000);
        $pix = $this->pixFromBruno(20.00);

        $suggestion = app(BankCatalogService::class)->suggest($pix->fresh());
        $this->assertSame('settlement', $suggestion?->choice->action);
        $this->assertEqualsCanonicalizing([$brunos->id, $leticias->id], $suggestion->choice->occurrenceIds);

        $this->actingAs($this->leticia)->post(route('bank.transactions.confirm', $pix))->assertSessionHasNoErrors();

        $this->assertSame(1, PaymentEvent::query()->where('expense_occurrence_id', $brunos->id)->count());
        $this->assertFalse($late->fresh()->isPaid());

        // Each side undone on its own keeps the expenses paid by the other.
        app(BankCatalogService::class)->reopen($pix->fresh(), $this->leticia);
        $this->assertTrue($brunos->fresh()->isPaid());

        app(BankCatalogService::class)->confirmSuggestion($pix->fresh(), $this->leticia);
        app(HouseholdSettlementService::class)->undo(HouseholdSettlement::query()->sole(), $this->bruno);
        $this->assertTrue($brunos->fresh()->isPaid());
        $this->assertNull($brunos->fresh()->household_settlement_id);
    }
}
