<?php

namespace App\Http\Controllers\Decisions;

use App\Enums\DecisionSide;
use App\Http\Controllers\Concerns\InteractsWithHousehold;
use App\Http\Controllers\Controller;
use App\Http\Requests\Decisions\DecisionOrderRequest;
use App\Http\Requests\Decisions\DecisionRequest;
use App\Models\Decision;
use App\Models\DecisionItem;
use App\Services\DecisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DecisionController extends Controller
{
    use InteractsWithHousehold;

    public function __construct(private readonly DecisionService $decisions)
    {
        //
    }

    /**
     * The household's decisions, in the order its members arranged them.
     */
    public function index(Request $request): Response
    {
        $decisions = $this->household($request)->decisions()
            ->with('creator')
            ->withCount([
                'items as pros_count' => fn ($query) => $query->where('side', DecisionSide::Pro),
                'items as cons_count' => fn ($query) => $query->where('side', DecisionSide::Con),
            ])
            ->orderBy('sort_order')
            ->latest('id')
            ->get();

        return Inertia::render('decisions/index', [
            'decisions' => $decisions->map(fn (Decision $decision) => [
                'id' => $decision->id,
                'title' => $decision->title,
                'created_by' => $decision->creator?->firstName(),
                'updated_at' => $decision->updated_at?->toIso8601String(),
                'pros_count' => (int) $decision->getAttribute('pros_count'),
                'cons_count' => (int) $decision->getAttribute('cons_count'),
            ])->values(),
        ]);
    }

    /**
     * One decision as a tree: its pros on one side, its cons on the other.
     */
    public function show(Decision $decision): Response
    {
        Gate::authorize('view', $decision);

        $items = $decision->items()->with('creator')->get();

        return Inertia::render('decisions/show', [
            'decision' => [
                'id' => $decision->id,
                'title' => $decision->title,
                'created_by' => $decision->creator?->firstName(),
                'created_at' => $decision->created_at?->toIso8601String(),
                'items' => $items->map(fn (DecisionItem $item) => $item->toPresenter())->values(),
            ],
        ]);
    }

    public function store(DecisionRequest $request): RedirectResponse
    {
        $decision = $this->decisions->create($this->household($request), $this->user($request), (string) $request->validated('title'));

        return to_route('decisions.show', $decision);
    }

    public function update(DecisionRequest $request, Decision $decision): RedirectResponse
    {
        $decision->update(['title' => $request->validated('title')]);

        $this->toast('Decisão renomeada.');

        return back();
    }

    /**
     * Save the order the decisions were dragged into.
     */
    public function order(DecisionOrderRequest $request): RedirectResponse
    {
        $this->decisions->reorder($this->household($request), $request->ids());

        return back();
    }

    public function destroy(Decision $decision): RedirectResponse
    {
        Gate::authorize('delete', $decision);

        $decision->delete();

        $this->toast('Decisão excluída.');

        return to_route('decisions.index');
    }
}
