<?php

namespace App\Models;

use App\Enums\DecisionSide;
use Carbon\CarbonImmutable;
use Database\Factories\DecisionItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One pro or con of a decision.
 *
 * @property int $id
 * @property int $decision_id
 * @property DecisionSide $side
 * @property string $title
 * @property string|null $comment
 * @property int $sort_order
 * @property int|null $created_by_user_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['decision_id', 'side', 'title', 'comment', 'sort_order', 'created_by_user_id'])]
class DecisionItem extends Model
{
    public const MAX_TITLE = 120;

    public const MAX_COMMENT = 1000;

    /** @use HasFactory<DecisionItemFactory> */
    use HasFactory;

    /**
     * Changing an item counts as updating its decision.
     *
     * @var list<string>
     */
    protected $touches = ['decision'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['side' => DecisionSide::class, 'sort_order' => 'integer'];
    }

    /**
     * @return BelongsTo<Decision, $this>
     */
    public function decision(): BelongsTo
    {
        return $this->belongsTo(Decision::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return array{id: int, side: string, title: string, comment: string|null, created_by: string|null}
     */
    public function toPresenter(): array
    {
        return [
            'id' => $this->id,
            'side' => $this->side->value,
            'title' => $this->title,
            'comment' => $this->comment,
            'created_by' => $this->creator?->firstName(),
        ];
    }
}
