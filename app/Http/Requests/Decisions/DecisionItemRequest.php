<?php

namespace App\Http\Requests\Decisions;

use App\Enums\DecisionSide;
use App\Http\Requests\Finance\FinanceRequest;
use App\Models\DecisionItem;
use Illuminate\Validation\Rule;

/**
 * Validates a new or edited pro or con. The decision in the route is
 * authorized through its policy, and the item is scoped to that decision.
 */
class DecisionItemRequest extends FinanceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'side' => ['required', Rule::enum(DecisionSide::class)],
            'title' => ['required', 'string', 'max:'.DecisionItem::MAX_TITLE],
            'comment' => ['nullable', 'string', 'max:'.DecisionItem::MAX_COMMENT],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['side' => 'lado', 'title' => 'título', 'comment' => 'comentário'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['title.required' => 'Informe o título.'];
    }

    /**
     * @return array{side: DecisionSide, title: string, comment: string|null}
     */
    public function item(): array
    {
        return [
            'side' => DecisionSide::from((string) $this->validated('side')),
            'title' => (string) $this->validated('title'),
            'comment' => $this->nullableText('comment'),
        ];
    }
}
