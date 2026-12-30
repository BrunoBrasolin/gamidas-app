<?php

namespace App\Http\Requests\Bank;

use App\Http\Requests\Finance\FinanceRequest;

/**
 * The transactions picked in the inbox to cancel out together. Whether they
 * belong to the user and add up is checked by the service, on locked rows.
 */
class OffsetBankTransactionsRequest extends FinanceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'transaction_ids' => ['required', 'array', 'min:2', 'max:50'],
            'transaction_ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'transaction_ids.min' => 'Escolha pelo menos duas transações para compensar.',
            'transaction_ids.max' => 'Escolha no máximo 50 transações por vez.',
        ];
    }

    /**
     * @return list<int>
     */
    public function transactionIds(): array
    {
        return array_values(array_map(intval(...), (array) $this->validated('transaction_ids')));
    }
}
