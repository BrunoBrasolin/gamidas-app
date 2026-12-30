<?php

namespace App\Http\Requests\Finance;

/**
 * Settling a month, with the difference shown on the page (in cents): the
 * service refuses it when that is no longer the balance.
 */
class HouseholdSettlementRequest extends FinanceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'month' => $this->monthRules(),
            'net_cents' => ['required', 'integer'],
        ];
    }
}
