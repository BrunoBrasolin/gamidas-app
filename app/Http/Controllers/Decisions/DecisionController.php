<?php

namespace App\Http\Controllers\Decisions;

use App\Enums\DecisionSide;
use App\Http\Controllers\Concerns\InteractsWithHousehold;
use App\Http\Controllers\Controller;
use App\Http\Requests\Decisions\DecisionRequest;
use App\Models\Decision;
use App\Models\DecisionItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DecisionController extends Controller
{
    use InteractsWithHousehold;

    /**
     * The household's decisions, the ones changed last first.
     */
    public function index(Request $request): Response
    {
        $decisions = $this->household($request)->decisions()
            ->with('creator')
            ->withCount([
                'items as pros_count' => fn ($query) => $query->where('side', DecisionSide::Pro),
                'items as cons_count' => fn ($query) => $query->where('side', DecisionSide::Con),
            ])
            ->latest('updated_at')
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
        $decision = $this->household($request)->decisions()->create([
            'title' => $request->validated('title'),
            'created_by_user_id' => $this->user($request)->id,
        ]);

        return to_route('decisions.show', $decision);
    }

    public function update(DecisionRequest $request, Decision $decision): RedirectResponse
    {
        $decision->update(['title' => $request->validated('title')]);

        $this->toast('Decisão renomeada.');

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
