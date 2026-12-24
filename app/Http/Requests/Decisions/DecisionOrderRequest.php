<?php

namespace App\Http\Requests\Decisions;

use App\Http\Requests\Finance\FinanceRequest;

/**
 * Validates the new order of the household's decisions, or of the items of
 * the decision in the route.
 */
class DecisionOrderRequest extends FinanceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'max:1000'],
            'ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_values(array_map('intval', (array) $this->validated('ids')));
    }
}
