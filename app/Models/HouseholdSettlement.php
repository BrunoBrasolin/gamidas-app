<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Services\HouseholdSettlementService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The settlement of a month ("Acerto do mês"): what the two members owed
 * each other on its household expenses, netted into a single payment that
 * the payer registered. See {@see HouseholdSettlementService}.
 *
 * @property int $id
 * @property int $household_id
 * @property CarbonImmutable $month
 * @property int $payer_user_id Who paid the difference and registered it.
 * @property int $receiver_user_id
 * @property int $amount_cents The difference; zero when they were even.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, ExpenseOccurrence> $occurrences
 */
#[Fillable(['household_id', 'month', 'payer_user_id', 'receiver_user_id', 'amount_cents'])]
class HouseholdSettlement extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month' => DateOnly::class,
            'amount_cents' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Household, $this>
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /**
     * The expenses it paid, of both members.
     *
     * @return HasMany<ExpenseOccurrence, $this>
     */
    public function occurrences(): HasMany
    {
        return $this->hasMany(ExpenseOccurrence::class);
    }
}
