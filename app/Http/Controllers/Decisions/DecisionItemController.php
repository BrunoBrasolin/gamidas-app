<?php

namespace App\Http\Controllers\Decisions;

use App\Http\Controllers\Concerns\InteractsWithHousehold;
use App\Http\Controllers\Controller;
use App\Http\Requests\Decisions\DecisionItemRequest;
use App\Http\Requests\Decisions\DecisionOrderRequest;
use App\Models\Decision;
use App\Models\DecisionItem;
use App\Services\DecisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The pros and cons of a decision. The routes scope the item to the decision,
 * whose policy decides who may change it.
 */
class DecisionItemController extends Controller
{
    use InteractsWithHousehold;

    public function __construct(private readonly DecisionService $decisions)
    {
        //
    }

    public function store(DecisionItemRequest $request, Decision $decision): RedirectResponse
    {
        $this->decisions->addItem($decision, $this->user($request), $request->item());

        return back();
    }

    public function update(DecisionItemRequest $request, Decision $decision, DecisionItem $item): RedirectResponse
    {
        $this->decisions->updateItem($decision, $item, $request->item());

        return back();
    }

    /**
     * Save the order the items of one side were dragged into.
     */
    public function order(DecisionOrderRequest $request, Decision $decision): RedirectResponse
    {
        $this->decisions->reorderItems($decision, $request->ids());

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
