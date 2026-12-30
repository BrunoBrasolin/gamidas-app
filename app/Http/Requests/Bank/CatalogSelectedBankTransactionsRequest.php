<?php

namespace App\Http\Requests\Bank;

use App\Http\Requests\Finance\FinanceRequest;
use App\Services\Bank\BankCatalogService;
use Illuminate\Validation\Rule;

/**
 * The transactions picked in the inbox to ignore or to record as personal
 * at once. Whether they belong to the user and are still pending is checked
 * by the service, on locked rows.
 */
class CatalogSelectedBankTransactionsRequest extends FinanceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['ignore', 'personal'])],
            'transaction_ids' => ['required', 'array', 'min:1', 'max:'.BankCatalogService::SELECTED_LIMIT],
            'transaction_ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['action' => 'tipo'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'transaction_ids.required' => 'Escolha pelo menos uma transação.',
            'transaction_ids.max' => 'Escolha no máximo '.BankCatalogService::SELECTED_LIMIT.' transações por vez.',
        ];
    }

    /**
     * @return list<int>
     */
    public function transactionIds(): array
    {
        return array_values(array_map(intval(...), (array) $this->validated('transaction_ids')));
    }

    public function ignores(): bool
    {
        return $this->validated('action') === 'ignore';
    }
}
