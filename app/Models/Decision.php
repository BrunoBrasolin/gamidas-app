<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\DecisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Something the household is deciding, weighed by its pros and cons.
 *
 * @property int $id
 * @property int $household_id
 * @property string $title
 * @property int $sort_order
 * @property int|null $created_by_user_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['household_id', 'title', 'sort_order', 'created_by_user_id'])]
class Decision extends Model
{
    public const MAX_TITLE = 120;

    /** @use HasFactory<DecisionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /**
     * @return BelongsTo<Household, $this>
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * The pros and cons, each side in the order its items were arranged.
     *
     * @return HasMany<DecisionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(DecisionItem::class)->orderBy('sort_order')->orderBy('id');
    }
}
