<?php

namespace App\Http\Requests;

use App\Models\Card;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Règles de validation partagées par CardController et Api\ApiCardController.
 * L'autorisation est faite dans les controllers via CardPolicy.
 */
class CardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_.-]+$/', Rule::unique('cards', 'code')->ignore($this->route('card'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'deck' => ['required', Rule::in(Card::DECKS)],
            'killer_character_id' => ['nullable', 'integer', 'exists:killer_characters,id', 'required_if:deck,skill'],
            'speed' => ['nullable', Rule::in(Card::SPEEDS)],
            'cost' => ['required', 'integer', 'min:0', 'max:5'],
            'noisy' => ['boolean'],
            'permanent' => ['boolean'],
            'unlock_level' => ['nullable', 'integer', 'min:1', 'max:5'],
            'effect_code' => ['nullable', 'string', 'max:100'],
            'params' => ['nullable', 'array'],
            'copies' => ['required', 'integer', 'min:1', 'max:20'],
            'active' => ['boolean'],
        ];

        // En mise à jour, tous les champs sont facultatifs (PATCH partiel côté API).
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules = array_map(fn (array $r) => ['sometimes', ...$r], $rules);
        }

        return $rules;
    }
}
