<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Règles de validation partagées par SurvivorCharacterController et Api\ApiSurvivorCharacterController.
 * L'autorisation est faite dans les controllers via SurvivorCharacterPolicy.
 */
class SurvivorCharacterRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/', Rule::unique('survivor_characters', 'code')->ignore($this->route('survivor_character'))],
            'description' => ['nullable', 'string', 'max:5000'],
            'ability_code' => ['nullable', 'string', 'max:100'],
            'ability_description' => ['nullable', 'string', 'max:2000'],
            'inventory_size' => ['nullable', 'integer', 'min:0', 'max:20'],
            'starting_items' => ['nullable', 'array'],
            'active' => ['boolean'],
        ];

        // En mise à jour, tous les champs sont facultatifs (PATCH partiel côté API).
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules = array_map(fn (array $r) => ['sometimes', ...$r], $rules);
        }

        return $rules;
    }
}
