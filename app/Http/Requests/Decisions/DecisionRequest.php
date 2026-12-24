<?php

namespace App\Http\Requests\Decisions;

use App\Http\Requests\Finance\FinanceRequest;
use App\Models\Decision;

/**
 * Validates the name of a new or renamed decision.
 */
class DecisionRequest extends FinanceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:'.Decision::MAX_TITLE]];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['title' => 'nome da decisão'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['title.required' => 'Informe o nome da decisão.'];
    }
}
