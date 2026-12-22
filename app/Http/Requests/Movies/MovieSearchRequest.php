<?php

namespace App\Http\Requests\Movies;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A title to look for on TMDB and the page of results.
 */
class MovieSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'query' => ['required', 'string', 'max:100'],
            // TMDB serves at most 500 pages.
            'page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    public function title(): string
    {
        return $this->string('query')->squish()->toString();
    }

    public function page(): int
    {
        return $this->integer('page', 1) ?: 1;
    }
}
