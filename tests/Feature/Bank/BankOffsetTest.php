<?php

namespace Tests\Feature\Bank;

use App\Enums\BankAccountType;
use App\Enums\BankReviewStatus;
use App\Enums\BankRuleAction;
use App\Models\AuditLog;
use App\Models\BankConnection;
use App\Models\BankRule;
use App\Models\BankTransaction;
use App\Models\PersonalTransaction;
use App\Services\Bank\BankCatalogService;
use App\Services\Bank\BankOffsetService;
use App\Services\Bank\BankSyncService;
use App\Services\Bank\CatalogChoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesHousehold;
use Tests\Concerns\FakesPluggy;
use Tests\TestCase;

class BankOffsetTest extends TestCase
{
    use CreatesHousehold, FakesPluggy, RefreshDatabase;

    private BankConnection $connection;

    protected function setUp(): void
    {
        parent::setUp();

        Date::setTestNow('2026-11-19 12:00:00');
        $this->configurePluggy();
        $this->createHousehold();
        $this->pluggyItem();
        $this->fakePluggy();
        $this->connection = $this->createBankConnection($this->bruno, 'item-nubank', ['import_from' => '2026-10-01']);
    }

    protected function tearDown(): void
    {
        Date::setTestNow();

        parent::tearDown();
    }

    private function sync(): void
    {
        app(BankSyncService::class)->sync($this->connection->fresh());
    }

    private function iofCharge(string $id = 'tx-iof', string $date = '2026-10-23'): void
    {
        $this->pluggyTransaction('acc-card', $id, ['date' => $date.'T00:00:00.000Z', 'description' => 'IOF de "Zenrows.Com"', 'amount' => 12.77, 'type' => 'DEBIT']);
    }

    private function iofRefund(string $id = 'tx-iof-back', string $date = '2026-10-22'): void
    {
        $this->pluggyTransaction('acc-card', $id, ['date' => $date.'T00:00:00.000Z', 'description' => 'IOF de volta de Zenrows.Com', 'amount' => -12.77, 'type' => 'CREDIT']);
    }

    private function tx(string $pluggyId): BankTransaction
    {
        return BankTransaction::query()->where('pluggy_id', $pluggyId)->sole();
    }

    private function assertPaired(BankTransaction $first, BankTransaction $second): void
    {
        $first->refresh();
        $second->refresh();

        foreach ([[$first, $second], [$second, $first]] as [$side, $other]) {
            $this->assertSame(BankReviewStatus::Ignored, $side->review_status);
            $this->assertSame(BankTransaction::IGNORED_OFFSET, $side->ignore_reason);
            $this->assertSame($other->id, $side->offset_transaction_id);
        }
    }

    public function test_a_refund_dated_before_its_charge_cancels_it_out_automatically(): void
    {
        $this->iofCharge();
        $this->iofRefund();

        $this->sync();

        $this->assertPaired($this->tx('tx-iof'), $this->tx('tx-iof-back'));
        $this->assertSame(0, app(BankCatalogService::class)->pendingOf($this->bruno)->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'bank.offset', 'user_id' => null]);
    }

    public function test_the_refund_arriving_in_a_later_sync_pairs_too(): void
    {
        $this->iofCharge();
        $this->sync();
        $this->assertTrue($this->tx('tx-iof')->isPending());

        Date::setTestNow('2026-11-20 12:00:00');
        $this->iofRefund();
        $this->pluggyTransactions['acc-card'][1]['createdAt'] = '2026-11-20T08:00:00.000Z';
        $this->sync();

        $this->assertPaired($this->tx('tx-iof'), $this->tx('tx-iof-back'));
    }

    public function test_pairs_imported_before_matching_are_caught_when_read_again(): void
    {
        $card = $this->createBankAccount($this->connection, BankAccountType::Credit, 'acc-card');
        $charge = $this->createBankTransaction($card, ['id' => 'tx-iof', 'date' => '2026-10-23T00:00:00.000Z', 'description' => 'IOF de "Zenrows.Com"', 'amount' => 12.77]);
        $refund = $this->createBankTransaction($card, ['id' => 'tx-iof-back', 'date' => '2026-10-22T00:00:00.000Z', 'description' => 'IOF de volta de Zenrows.Com', 'amount' => -12.77, 'type' => 'CREDIT']);
        $this->connection->update(['synced_at' => Date::now()->subHour()]);
        $this->iofCharge();
        $this->iofRefund();

        $this->sync();

        $this->assertPaired($charge, $refund);
    }

    public function test_an_automatic_rule_does_not_catalogue_a_charge_its_refund_cancels(): void
    {
        BankRule::create([
            'user_id' => $this->bruno->id,
            'pattern' => 'iof de zenrows com',
            'label' => 'IOF de Zenrows',
            'action' => BankRuleAction::Personal,
            'auto_apply' => true,
        ]);
        $this->iofCharge();
        $this->iofRefund();

        $this->sync();

        $this->assertPaired($this->tx('tx-iof'), $this->tx('tx-iof-back'));
        $this->assertSame(0, PersonalTransaction::query()->count());
    }

    public function test_a_weak_pair_is_only_suggested(): void
    {
        $this->pluggyTransaction('acc-card', 'tx-buy', ['date' => '2026-11-10T00:00:00.000Z', 'description' => 'Loja Exemplo', 'amount' => 50]);
        $this->pluggyTransaction('acc-card', 'tx-credit', ['date' => '2026-11-12T00:00:00.000Z', 'description' => 'Crédito na fatura', 'amount' => -50, 'type' => 'CREDIT']);

        $this->sync();

        $buy = $this->tx('tx-buy');
        $credit = $this->tx('tx-credit');
        $this->assertTrue($buy->isPending());
        $this->assertTrue($credit->isPending());

        $suggestion = app(BankCatalogService::class)->suggest($credit);
        $this->assertSame('offset', $suggestion?->choice->action);
        $this->assertSame($buy->id, $suggestion->choice->offsetTransactionId);

        $this->actingAs($this->bruno)
            ->get(route('bank.inbox'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('transactions.data.0.id', $credit->id)
                ->where('transactions.data.0.suggestion.action', 'offset')
                ->where('transactions.data.0.offset_candidates.0.id', $buy->id));

        $this->actingAs($this->bruno)->post(route('bank.transactions.confirm', $credit))->assertSessionHasNoErrors();

        $this->assertPaired($buy, $credit);
    }

    public function test_weak_pairs_need_a_card_or_the_same_counterparty(): void
    {
        $checking = $this->createBankAccount($this->connection, BankAccountType::Bank, 'acc-checking');
        $sent = $this->createBankTransaction($checking, ['description' => 'Pix', 'amount' => -100, 'paymentData' => ['receiver' => ['name' => 'Ana Exemplo']]]);
        $other = $this->createBankTransaction($checking, ['description' => 'Pix', 'amount' => 100, 'type' => 'CREDIT', 'paymentData' => ['payer' => ['name' => 'Beto Exemplo']]]);
        $back = $this->createBankTransaction($checking, ['description' => 'Pix', 'amount' => 100, 'type' => 'CREDIT', 'paymentData' => ['payer' => ['name' => 'Ana Exemplo']]]);

        $catalog = app(BankCatalogService::class);

        $this->assertNull($catalog->suggest($other)?->choice->offsetTransactionId);
        $this->assertSame($sent->id, $catalog->suggest($back)?->choice->offsetTransactionId);
    }

    public function test_a_catalogued_charge_is_offered_to_undo_and_offset(): void
    {
        $this->iofCharge();
        $this->sync();
        $charge = $this->tx('tx-iof');
        app(BankCatalogService::class)->catalog($charge, $this->bruno, new CatalogChoice('personal'));
        $this->assertSame(1, PersonalTransaction::query()->count());

        Date::setTestNow('2026-11-20 12:00:00');
        $this->iofRefund();
        $this->pluggyTransactions['acc-card'][1]['createdAt'] = '2026-11-20T08:00:00.000Z';
        $this->sync();

        $refund = $this->tx('tx-iof-back');
        $this->assertTrue($refund->isPending());

        $suggestion = app(BankCatalogService::class)->suggest($refund);
        $this->assertSame('offset', $suggestion?->choice->action);
        $this->assertStringContainsString('já catalogada', $suggestion->label);

        $this->actingAs($this->bruno)->post(route('bank.transactions.confirm', $refund))->assertSessionHasNoErrors();

        $this->assertPaired($charge, $refund);
        $this->assertSame(0, PersonalTransaction::query()->count());
    }

    public function test_undoing_and_offsetting_fails_while_the_created_expense_is_paid(): void
    {
        $card = $this->createBankAccount($this->connection, BankAccountType::Credit, 'acc-card');
        $charge = $this->createBankTransaction($card, ['description' => 'Loja Exemplo', 'amount' => 80]);
        app(BankCatalogService::class)->catalog($charge, $this->bruno, new CatalogChoice('household'));
        $this->actingAs($this->leticia)->post(route('expenses.payment.store', $charge->fresh()->expense_occurrence_id))->assertSessionHasNoErrors();

        $refund = $this->createBankTransaction($card, ['description' => 'Estorno Loja Exemplo', 'amount' => -80, 'type' => 'CREDIT']);

        $this->actingAs($this->bruno)
            ->post(route('bank.transactions.confirm', $refund))
            ->assertSessionHasErrors('transaction');

        $this->assertTrue($charge->fresh()->isCatalogued());
        $this->assertTrue($refund->fresh()->isPending());
    }

    public function test_undo_on_either_side_brings_both_back(): void
    {
        $this->iofCharge();
        $this->iofRefund();
        $this->sync();
        $charge = $this->tx('tx-iof');
        $refund = $this->tx('tx-iof-back');

        $this->actingAs($this->bruno)->delete(route('bank.transactions.reopen', $refund))->assertSessionHasNoErrors();

        foreach ([$charge->fresh(), $refund->fresh()] as $side) {
            $this->assertTrue($side->isPending());
            $this->assertNull($side->offset_transaction_id);
            $this->assertNull($side->ignore_reason);
        }

        $this->assertSame(2, AuditLog::query()->where('action', 'bank.reopened')->count());
    }

    public function test_pairs_are_made_and_shown_by_hand(): void
    {
        $card = $this->createBankAccount($this->connection, BankAccountType::Credit, 'acc-card');
        $buy = $this->createBankTransaction($card, ['description' => 'Loja Exemplo', 'amount' => 30, 'date' => '2026-10-01T00:00:00.000Z']);
        $credit = $this->createBankTransaction($card, ['description' => 'Ajuste', 'amount' => -30, 'type' => 'CREDIT']);

        $this->actingAs($this->bruno)
            ->post(route('bank.transactions.catalog', $credit), ['action' => 'offset', 'offset_transaction_id' => $buy->id])
            ->assertSessionHasNoErrors();

        $this->assertPaired($buy, $credit);
        $this->assertDatabaseHas('audit_logs', ['action' => 'bank.offset', 'user_id' => $this->bruno->id]);

        $this->actingAs($this->bruno)
            ->get(route('bank.inbox', ['status' => 'ignored']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('transactions.data.0.offset.0.display_name', 'Loja Exemplo')
                ->where('transactions.data.1.offset.0.display_name', 'Ajuste'));
    }

    public function test_pairs_never_cross_accounts_values_or_members(): void
    {
        $card = $this->createBankAccount($this->connection, BankAccountType::Credit, 'acc-card');
        $checking = $this->createBankAccount($this->connection, BankAccountType::Bank, 'acc-checking');
        $charge = $this->createBankTransaction($card, ['description' => 'IOF de Exemplo', 'amount' => 10]);
        $otherAccount = $this->createBankTransaction($checking, ['description' => 'IOF de volta de Exemplo', 'amount' => 10, 'type' => 'CREDIT']);
        $otherValue = $this->createBankTransaction($card, ['description' => 'IOF de volta de Exemplo', 'amount' => -9.99, 'type' => 'CREDIT']);

        $leticiaCard = $this->createBankAccount($this->createBankConnection($this->leticia, 'item-leticia'), BankAccountType::Credit);
        $leticiaRefund = $this->createBankTransaction($leticiaCard, ['description' => 'IOF de volta de Exemplo', 'amount' => -10, 'type' => 'CREDIT']);

        $offsets = app(BankOffsetService::class);
        $this->assertNull($offsets->find($charge));
        $this->assertNull($offsets->find($otherAccount));
        $this->assertNull($offsets->find($otherValue));
        $this->assertNull($offsets->find($leticiaRefund));

        $this->actingAs($this->bruno)
            ->post(route('bank.transactions.catalog', $charge), ['action' => 'offset', 'offset_transaction_id' => $otherAccount->id])
            ->assertSessionHasErrors('offset_transaction_id');
        $this->actingAs($this->bruno)
            ->post(route('bank.transactions.catalog', $charge), ['action' => 'offset', 'offset_transaction_id' => $leticiaRefund->id])
            ->assertSessionHasErrors('offset_transaction_id');
    }

    public function test_the_closest_of_two_equal_charges_is_chosen(): void
    {
        $this->iofCharge('tx-iof-1', '2026-11-01');
        $this->iofCharge('tx-iof-2', '2026-11-15');
        $this->iofRefund('tx-iof-back', '2026-11-14');

        $this->sync();

        $this->assertPaired($this->tx('tx-iof-2'), $this->tx('tx-iof-back'));
        $this->assertTrue($this->tx('tx-iof-1')->isPending());
    }

    public function test_a_charge_the_bank_recreates_keeps_its_pair(): void
    {
        $this->pluggyTransaction('acc-card', 'tx-iof', ['date' => '2026-11-10T00:00:00.000Z', 'description' => 'IOF de "Zenrows.Com"', 'amount' => 12.77, 'status' => 'PENDING']);
        $this->iofRefund('tx-iof-back', '2026-11-09');
        $this->sync();
        $refund = $this->tx('tx-iof-back');
        $this->assertSame(BankTransaction::IGNORED_OFFSET, $refund->ignore_reason);

        Date::setTestNow('2026-11-20 12:00:00');
        $this->removePluggyTransaction('acc-card', 'tx-iof');
        $this->pluggyTransaction('acc-card', 'tx-iof-new', [
            'date' => '2026-11-10T00:00:00.000Z', 'description' => 'IOF de "Zenrows.Com"', 'amount' => 12.77, 'createdAt' => '2026-11-20T08:00:00.000Z',
        ]);
        $this->sync();

        $this->assertDatabaseMissing('bank_transactions', ['pluggy_id' => 'tx-iof']);
        $this->assertPaired($this->tx('tx-iof-new'), $refund);
    }

    public function test_a_side_the_bank_removes_releases_the_other(): void
    {
        $this->pluggyTransaction('acc-card', 'tx-iof', ['date' => '2026-11-10T00:00:00.000Z', 'description' => 'IOF de "Zenrows.Com"', 'amount' => 12.77, 'status' => 'PENDING']);
        $this->iofRefund('tx-iof-back', '2026-11-09');
        $this->sync();

        $this->removePluggyTransaction('acc-card', 'tx-iof');
        $this->sync();

        $refund = $this->tx('tx-iof-back');
        $this->assertTrue($refund->isPending());
        $this->assertNull($refund->offset_transaction_id);
        $this->assertNotNull($this->tx('tx-iof')->removed_at);
        $this->assertNull($this->tx('tx-iof')->offset_transaction_id);
    }

    /**
     * R$ 370,00 received and sent on in two transfers, R$ 366,64 and R$ 3,36.
     *
     * @return list<BankTransaction>
     */
    private function receivedAndSentInTwo(): array
    {
        $checking = $this->createBankAccount($this->connection, BankAccountType::Bank, 'acc-checking');

        return [
            $this->createBankTransaction($checking, ['id' => 'tx-in', 'description' => 'Transferência Recebida|Carlos Exemplo', 'amount' => 370, 'type' => 'CREDIT']),
            $this->createBankTransaction($checking, ['id' => 'tx-out-1', 'description' => 'Transferência enviada pelo Pix', 'amount' => -366.64]),
            $this->createBankTransaction($checking, ['id' => 'tx-out-2', 'description' => 'Transferência enviada pelo Pix|Carlos Exemplo', 'amount' => -3.36]),
        ];
    }

    /**
     * @param  list<BankTransaction>  $transactions
     * @return list<int>
     */
    private function ids(array $transactions): array
    {
        return array_map(fn (BankTransaction $transaction) => $transaction->id, $transactions);
    }

    public function test_one_transaction_cancels_out_several_that_add_up_to_it(): void
    {
        $transactions = $this->receivedAndSentInTwo();
        [$in, $first, $second] = $transactions;

        $this->actingAs($this->bruno)
            ->post(route('bank.inbox.offset'), ['transaction_ids' => [$second->id, $in->id, $first->id]])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        foreach ($transactions as $transaction) {
            $transaction->refresh();
            $this->assertSame(BankReviewStatus::Ignored, $transaction->review_status);
            $this->assertTrue($transaction->isOffset());
            $this->assertEqualsCanonicalizing(
                array_values(array_diff($this->ids($transactions), [$transaction->id])),
                $this->ids($transaction->offsetOthers()),
            );
        }

        $this->assertSame(0, PersonalTransaction::query()->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'bank.offset')->count());

        $this->actingAs($this->bruno)
            ->get(route('bank.inbox', ['status' => 'ignored']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('transactions.data', 3)
                ->has('transactions.data.0.offset', 2)
                ->where('transactions.data.2.offset.0.amount_cents', 36_664)
                ->where('transactions.data.2.offset.1.amount_cents', 336));
    }

    public function test_undoing_any_of_a_group_brings_all_back(): void
    {
        $transactions = $this->receivedAndSentInTwo();

        foreach ($transactions as $transaction) {
            app(BankOffsetService::class)->cancelOut($this->ids($transactions), $this->bruno->id, $this->bruno);

            $this->actingAs($this->bruno)->delete(route('bank.transactions.reopen', $transaction))->assertSessionHasNoErrors();

            foreach ($transactions as $side) {
                $side->refresh();
                $this->assertTrue($side->isPending());
                $this->assertNull($side->offset_transaction_id);
                $this->assertNull($side->ignore_reason);
            }
        }
    }

    public function test_undoing_a_group_leaves_other_pairs_alone(): void
    {
        $transactions = $this->receivedAndSentInTwo();
        app(BankOffsetService::class)->cancelOut($this->ids($transactions), $this->bruno->id, $this->bruno);
        $account = $transactions[0]->account;
        $charge = $this->createBankTransaction($account, ['amount' => -10]);
        $refund = $this->createBankTransaction($account, ['amount' => 10, 'type' => 'CREDIT']);
        app(BankOffsetService::class)->pair($charge, $refund, $this->bruno);

        app(BankOffsetService::class)->release($transactions[2]);

        $this->assertPaired($charge, $refund);
        $this->assertTrue($transactions[0]->fresh()->isPending());
    }

    public function test_a_group_must_add_up_and_be_pending_in_one_account_of_the_user(): void
    {
        [$in, $first, $second] = $this->receivedAndSentInTwo();
        $card = $this->createBankAccount($this->connection, BankAccountType::Credit, 'acc-card');
        $otherAccount = $this->createBankTransaction($card, ['amount' => 3.36]);
        $leticiaAccount = $this->createBankAccount($this->createBankConnection($this->leticia, 'item-leticia'), BankAccountType::Bank, 'acc-leticia');
        $leticias = $this->createBankTransaction($leticiaAccount, ['amount' => -3.36]);
        $catalogued = $this->createBankTransaction($in->account, ['amount' => -3.36]);
        app(BankCatalogService::class)->catalog($catalogued, $this->bruno, new CatalogChoice('personal'));

        $refused = [
            [$in->id],
            [$in->id, $first->id],
            [$first->id, $second->id],
            [$in->id, $first->id, $otherAccount->id],
            [$in->id, $first->id, $leticias->id],
            [$in->id, $first->id, $catalogued->id],
        ];

        foreach ($refused as $ids) {
            $this->actingAs($this->bruno)
                ->post(route('bank.inbox.offset'), ['transaction_ids' => $ids])
                ->assertSessionHasErrors('transaction_ids');
        }

        foreach ([$in, $first, $second, $otherAccount, $leticias] as $transaction) {
            $this->assertTrue($transaction->fresh()->isPending());
        }
    }

    public function test_a_group_survives_the_bank_recreating_its_hub_and_is_released_when_one_vanishes(): void
    {
        $this->pluggyTransaction('acc-card', 'tx-buy-1', ['date' => '2026-11-10T00:00:00.000Z', 'description' => 'Loja Um', 'amount' => 30, 'status' => 'PENDING']);
        $this->pluggyTransaction('acc-card', 'tx-buy-2', ['date' => '2026-11-10T00:00:00.000Z', 'description' => 'Loja Dois', 'amount' => 20, 'status' => 'PENDING']);
        $this->pluggyTransaction('acc-card', 'tx-credit', ['date' => '2026-11-12T00:00:00.000Z', 'description' => 'Ajuste', 'amount' => -50, 'type' => 'CREDIT']);
        $this->sync();
        $group = [$this->tx('tx-buy-1'), $this->tx('tx-buy-2'), $this->tx('tx-credit')];
        app(BankOffsetService::class)->cancelOut($this->ids($group), $this->bruno->id, $this->bruno);

        Date::setTestNow('2026-11-20 12:00:00');
        $this->removePluggyTransaction('acc-card', 'tx-buy-1');
        $this->pluggyTransaction('acc-card', 'tx-buy-new', [
            'date' => '2026-11-10T00:00:00.000Z', 'description' => 'Loja Um', 'amount' => 30, 'createdAt' => '2026-11-20T08:00:00.000Z',
        ]);
        $this->sync();

        $this->assertCount(2, $this->tx('tx-buy-new')->offsetOthers());
        $this->assertCount(2, $this->tx('tx-buy-2')->offsetOthers());

        $this->removePluggyTransaction('acc-card', 'tx-buy-2');
        $this->sync();

        $this->assertTrue($this->tx('tx-buy-new')->isPending());
        $this->assertTrue($this->tx('tx-credit')->isPending());
        $this->assertNull($this->tx('tx-credit')->offset_transaction_id);
    }
}
