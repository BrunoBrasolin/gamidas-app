<?php

namespace App\Services;

use App\Enums\OccurrenceStatus;
use App\Models\ExpenseOccurrence;
use App\Models\ExpenseShare;
use App\Models\HouseholdSettlement;
use App\Models\User;
use App\Support\Money;
use App\Support\Month;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What the two members of a household owe each other and the settlement of
 * a month ("Acerto do mês").
 *
 * Who registers an expense paid the bill, so the other member owes them
 * their share. The balance of a month nets both directions: owing 40 to
 * someone who owes 20 back means paying only 20. Settling pays every pending
 * expense of the month at once, each in the name of who owed its share.
 *
 * Only who owes the difference may settle. The reciprocal confirmation is
 * kept: they confirm what they owed, as in a single payment, and the shares
 * owed to them are paid by the discount, never on their word alone. Only for
 * households of exactly two members.
 */
final class HouseholdSettlementService
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly AuditLogger $audit,
    ) {
        //
    }

    /**
     * The month's open balance as the user sees it, or null when the
     * household does not have exactly two members. A positive net is what the
     * user pays; a negative one, what they receive.
     *
     * @return array{partner: array{user_id: int, first_name: string}, month: string, count: int, owed_by_me_cents: int, owed_to_me_cents: int, net_cents: int, awaiting_amount_count: int, can_settle: bool, earlier: list<array{month: string, net_cents: int}>, settlements: list<array{id: int, paid_by_me: bool, amount_cents: int, count: int, date: string, can_undo: bool}>}|null
     */
    public function balance(User $user, CarbonImmutable $month): ?array
    {
        $partner = $user->household()?->otherMember($user);

        if ($partner === null) {
            return null;
        }

        $month = $month->startOfMonth();
        // Earlier months are listed from last month on; the month on screen
        // always counts, however old it is.
        $from = Month::oldestFollowedUp()->min($month);
        $open = $this->openExpenses($user, $partner)
            ->whereBetween('billing_month', [$from->toDateString(), $month->toDateString()])
            ->with('shares')
            ->orderBy('billing_month')
            ->get()
            ->groupBy(fn (ExpenseOccurrence $occurrence) => Month::key($occurrence->billing_month));

        $current = $open->pull(Month::key($month)) ?? new Collection;
        [$mine, $theirs] = $this->owed($current, $user);

        $earlier = $open
            ->map(function (Collection $occurrences, string $key) use ($user) {
                [$mine, $theirs] = $this->owed($occurrences, $user);

                return ['month' => $key, 'net_cents' => $mine - $theirs];
            })
            ->values()
            ->all();

        return [
            'partner' => ['user_id' => $partner->id, 'first_name' => $partner->firstName()],
            'month' => Month::key($month),
            'count' => $current->count(),
            'owed_by_me_cents' => $mine,
            'owed_to_me_cents' => $theirs,
            'net_cents' => $mine - $theirs,
            'awaiting_amount_count' => ExpenseOccurrence::query()->visibleTo($user)->forMonth($month)->awaitingAmount()->count(),
            'can_settle' => $current->isNotEmpty() && $mine >= $theirs,
            'earlier' => array_values($earlier),
            'settlements' => $this->settlementsOf($user, $month),
        ];
    }

    /**
     * Settle the month: every pending expense with an amount becomes paid.
     * All or nothing.
     *
     * @param  int  $expectedNetCents  The difference the user agreed to pay: refused when an expense changed it in the meantime.
     */
    public function settle(User $actor, CarbonImmutable $month, int $expectedNetCents): HouseholdSettlement
    {
        $household = $actor->household();
        $partner = $household?->otherMember($actor);

        if ($household === null || $partner === null) {
            throw ValidationException::withMessages(['settlement' => 'O acerto do mês só funciona numa residência de duas pessoas.']);
        }

        $month = $month->startOfMonth();

        return DB::transaction(function () use ($household, $actor, $partner, $month, $expectedNetCents) {
            $occurrences = $this->openExpenses($actor, $partner)
                ->forMonth($month)
                ->orderBy('id')
                ->lockForUpdate()
                ->with('shares')
                ->get();

            if ($occurrences->isEmpty()) {
                throw ValidationException::withMessages(['settlement' => 'Não há despesas pendentes para acertar neste mês.']);
            }

            [$mine, $theirs] = $this->owed($occurrences, $actor);
            $net = $mine - $theirs;

            if ($net !== $expectedNetCents) {
                throw ValidationException::withMessages(['settlement' => 'O saldo mudou enquanto a página estava aberta. Confira o novo valor antes de acertar.']);
            }

            if ($net < 0) {
                throw ValidationException::withMessages(['settlement' => "Quem registra o acerto é quem paga a diferença: {$partner->firstName()} deve ".Money::format(-$net).' a você.']);
            }

            $settlement = HouseholdSettlement::create([
                'household_id' => $household->id,
                'month' => $month,
                'payer_user_id' => $actor->id,
                'receiver_user_id' => $partner->id,
                'amount_cents' => $net,
            ]);

            $note = 'Acerto de '.$month->format('m/Y').': '.($net === 0
                ? 'as partes dos dois se anularam'
                : "{$actor->firstName()} pagou ".Money::format($net)." a {$partner->firstName()}");

            foreach ($occurrences as $occurrence) {
                $payer = $occurrence->created_by_user_id === $actor->id ? $partner : $actor;
                $this->payments->confirm($occurrence, $actor, payer: $payer, note: $note)
                    ->update(['household_settlement_id' => $settlement->id]);
            }

            $this->audit->record('settlement.created', $settlement, $actor, $household->id, null, [
                'month' => Month::key($month),
                'amount_cents' => $net,
                'owed_by_payer_cents' => $mine,
                'owed_to_payer_cents' => $theirs,
                'occurrence_ids' => $occurrences->modelKeys(),
            ]);

            return $settlement;
        });
    }

    /**
     * Undo a settlement: its expenses become pending again, except those a
     * transfer in a member's bank also settled, which stay paid by it.
     */
    public function undo(HouseholdSettlement $settlement, User $actor): void
    {
        DB::transaction(function () use ($settlement, $actor) {
            $settlement = HouseholdSettlement::query()->lockForUpdate()->findOrFail($settlement->id);
            $occurrences = $settlement->occurrences()->orderBy('id')->lockForUpdate()->get();

            foreach ($occurrences as $occurrence) {
                $occurrence->update(['household_settlement_id' => null]);

                if ($occurrence->isPaid() && ! $occurrence->isSettled()) {
                    $this->payments->reopen($occurrence, $actor, 'Acerto do mês desfeito.');
                }
            }

            $this->audit->record('settlement.undone', $settlement, $actor, $settlement->household_id, [
                'month' => Month::key($settlement->month),
                'amount_cents' => $settlement->amount_cents,
                'occurrence_ids' => $occurrences->modelKeys(),
            ]);

            $settlement->delete();
        });
    }

    /**
     * Pending expenses with an amount, registered by either member.
     *
     * @return Builder<ExpenseOccurrence>
     */
    private function openExpenses(User $user, User $partner): Builder
    {
        return ExpenseOccurrence::query()
            ->visibleTo($user)
            ->where('status', OccurrenceStatus::Pending)
            ->where('amount_cents', '>', 0)
            ->whereIn('created_by_user_id', [$user->id, $partner->id]);
    }

    /**
     * What the user owes on the expenses the other member registered, and
     * what the other member owes on the user's.
     *
     * @param  Collection<int, ExpenseOccurrence>  $occurrences
     * @return array{int, int}
     */
    private function owed(Collection $occurrences, User $user): array
    {
        $mine = 0;
        $theirs = 0;

        foreach ($occurrences as $occurrence) {
            if ($occurrence->created_by_user_id === $user->id) {
                $theirs += (int) $occurrence->shares->reject(fn (ExpenseShare $share) => $share->user_id === $user->id)->sum('amount_cents');
            } else {
                $mine += (int) $occurrence->shares->filter(fn (ExpenseShare $share) => $share->user_id === $user->id)->sum('amount_cents');
            }
        }

        return [$mine, $theirs];
    }

    /**
     * @return list<array{id: int, paid_by_me: bool, amount_cents: int, count: int, date: string, can_undo: bool}>
     */
    private function settlementsOf(User $user, CarbonImmutable $month): array
    {
        return array_values(HouseholdSettlement::query()
            ->where('household_id', $user->householdId())
            ->where('month', $month->toDateString())
            ->withCount('occurrences')
            ->orderBy('id')
            ->get()
            ->map(fn (HouseholdSettlement $settlement) => [
                'id' => $settlement->id,
                'paid_by_me' => $settlement->payer_user_id === $user->id,
                'amount_cents' => $settlement->amount_cents,
                'count' => (int) $settlement->getAttribute('occurrences_count'),
                'date' => (string) $settlement->created_at?->toDateString(),
                'can_undo' => $user->can('delete', $settlement),
            ])
            ->all());
    }
}
