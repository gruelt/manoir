<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Règles de validation partagées par KillerCharacterController et Api\ApiKillerCharacterController.
 * L'autorisation est faite dans les controllers via KillerCharacterPolicy.
 */
class KillerCharacterRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/', Rule::unique('killer_characters', 'code')->ignore($this->route('killer_character'))],
            'description' => ['nullable', 'string', 'max:5000'],
            'base_strength' => ['required', 'integer', 'min:1', 'max:10'],
            'stealth_steps' => ['nullable', 'integer', 'min:1', 'max:6'],
            'levels' => ['nullable', 'array'],
            'active' => ['boolean'],
        ];

        // En mise à jour, tous les champs sont facultatifs (PATCH partiel côté API).
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules = array_map(fn (array $r) => ['sometimes', ...$r], $rules);
        }

        return $rules;
    }
}
