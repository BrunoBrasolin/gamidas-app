<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Concerns\InteractsWithHousehold;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\HouseholdSettlementRequest;
use App\Models\HouseholdSettlement;
use App\Services\HouseholdSettlementService;
use App\Support\Month;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The settlement of a month between the two members ("Acerto do mês").
 */
class HouseholdSettlementController extends Controller
{
    use InteractsWithHousehold;

    public function store(HouseholdSettlementRequest $request, HouseholdSettlementService $settlements): RedirectResponse
    {
        $month = $request->month('month') ?? Month::current();

        $settlements->settle($this->user($request), $month, (int) $request->validated('net_cents'));

        $this->toast('Acerto de '.$month->format('m/Y').' registrado: as despesas do mês estão pagas.');

        return back();
    }

    public function destroy(Request $request, HouseholdSettlement $settlement, HouseholdSettlementService $settlements): RedirectResponse
    {
        Gate::authorize('delete', $settlement);

        $settlements->undo($settlement, $this->user($request));

        $this->toast('Acerto desfeito: as despesas voltaram a ficar pendentes.', 'info');

        return back();
    }
}
