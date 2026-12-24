<?php

namespace App\Services;

use App\Models\Decision;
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
}
