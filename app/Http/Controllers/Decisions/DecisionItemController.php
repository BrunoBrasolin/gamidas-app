<?php

namespace App\Http\Controllers\Decisions;

use App\Http\Controllers\Concerns\InteractsWithHousehold;
use App\Http\Controllers\Controller;
use App\Http\Requests\Decisions\DecisionItemRequest;
use App\Models\Decision;
use App\Models\DecisionItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The pros and cons of a decision. The routes scope the item to the decision,
 * whose policy decides who may change it.
 */
class DecisionItemController extends Controller
{
    use InteractsWithHousehold;

    public function store(DecisionItemRequest $request, Decision $decision): RedirectResponse
    {
        $decision->items()->create([
            ...$request->item(),
            'created_by_user_id' => $this->user($request)->id,
        ]);

        return back();
    }

    public function update(DecisionItemRequest $request, Decision $decision, DecisionItem $item): RedirectResponse
    {
        $item->update($request->item());

        return back();
    }

    public function destroy(Decision $decision, DecisionItem $item): RedirectResponse
    {
        Gate::authorize('update', $decision);

        $item->delete();

        $this->toast('Item removido.');

        return back();
    }
}
