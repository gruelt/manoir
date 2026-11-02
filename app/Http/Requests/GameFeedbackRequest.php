<?php

namespace App\Http\Requests;

use App\Models\GameFeedback;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GameFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // GameFeedbackPolicy dans les controllers
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'game_id' => ['required', 'integer', 'exists:games,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'balance' => ['required', Rule::in(GameFeedback::BALANCES)],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            unset($rules['game_id']);
            $rules = array_map(fn (array $r) => ['sometimes', ...$r], $rules);
        }

        return $rules;
    }
}
