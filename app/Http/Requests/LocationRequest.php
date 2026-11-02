<?php

namespace App\Http\Requests;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Règles de validation partagées par LocationController et Api\ApiLocationController.
 * L'autorisation est faite dans les controllers via LocationPolicy.
 */
class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'map_id' => ['required', 'integer', 'exists:maps,id'],
            'code' => ['required', 'string', 'max:10', Rule::unique('locations', 'code')->where('map_id', $this->input('map_id'))->ignore($this->route('location'))],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'zone' => ['required', Rule::in(Location::ZONES)],
            'is_item_location' => ['boolean'],
            'is_radio' => ['boolean'],
            'exit_type' => ['nullable', Rule::in(Location::EXIT_TYPES)],
            'x' => ['required', 'integer'],
            'y' => ['required', 'integer'],
            'active' => ['boolean'],
        ];

        // En mise à jour, tous les champs sont facultatifs (PATCH partiel côté API).
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules = array_map(fn (array $r) => ['sometimes', ...$r], $rules);
        }

        return $rules;
    }
}
