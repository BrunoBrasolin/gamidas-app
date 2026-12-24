<?php

namespace App\Services;

use App\Enums\DecisionSide;
use App\Models\Decision;
use App\Models\DecisionItem;
use App\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DecisionService
{
    /**
     * Create a decision at the top of the household's list.
     */
    public function create(Household $household, User $creator, string $title): Decision
    {
        return $household->decisions()->create([
            'title' => $title,
            'sort_order' => (int) $household->decisions()->min('sort_order') - 1,
            'created_by_user_id' => $creator->id,
        ]);
    }

    /**
     * Save the order of the list. Ids of other households are ignored, and
     * the decisions do not count as updated.
     *
     * @param  list<int>  $ids
     */
    public function reorder(Household $household, array $ids): void
    {
        DB::transaction(function () use ($household, $ids) {
            foreach ($ids as $position => $id) {
                $household->decisions()->whereKey($id)->toBase()->update(['sort_order' => $position + 1]);
            }
        });
    }

    /**
     * Add a pro or con at the end of its side.
     *
     * @param  array{side: DecisionSide, title: string, comment: string|null}  $data
     */
    public function addItem(Decision $decision, User $creator, array $data): DecisionItem
    {
        return $decision->items()->create([
            ...$data,
            'sort_order' => $this->nextPosition($decision),
            'created_by_user_id' => $creator->id,
        ]);
    }

    /**
     * Change an item. One that moves to the other side goes to its end.
     *
     * @param  array{side: DecisionSide, title: string, comment: string|null}  $data
     */
    public function updateItem(Decision $decision, DecisionItem $item, array $data): void
    {
        if ($data['side'] !== $item->side) {
            $item->sort_order = $this->nextPosition($decision);
        }

        $item->fill($data)->save();
    }

    /**
     * Save the order of one side. Ids of other decisions are ignored.
     *
     * @param  list<int>  $ids
     */
    public function reorderItems(Decision $decision, array $ids): void
    {
        DB::transaction(function () use ($decision, $ids) {
            foreach ($ids as $position => $id) {
                DecisionItem::query()->whereBelongsTo($decision)->whereKey($id)->toBase()->update(['sort_order' => $position + 1]);
            }
        });
    }

    private function nextPosition(Decision $decision): int
    {
        return (int) DecisionItem::query()->whereBelongsTo($decision)->max('sort_order') + 1;
    }
}
