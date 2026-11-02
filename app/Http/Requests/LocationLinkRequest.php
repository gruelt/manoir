<?php

namespace App\Http\Requests;

use App\Models\LocationLink;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Règles de validation partagées par LocationLinkController et Api\ApiLocationLinkController.
 * L'autorisation est faite dans les controllers via LocationLinkPolicy.
 */
class LocationLinkRequest extends FormRequest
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
            'from_location_id' => ['required', 'integer', Rule::exists('locations', 'id')->where('map_id', $this->input('map_id'))],
            'to_location_id' => ['required', 'integer', 'different:from_location_id', Rule::exists('locations', 'id')->where('map_id', $this->input('map_id'))],
            'type' => ['required', Rule::in(LocationLink::TYPES)],
        ];

        // En mise à jour, tous les champs sont facultatifs (PATCH partiel côté API).
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules = array_map(fn (array $r) => ['sometimes', ...$r], $rules);
        }

        return $rules;
    }

    /** Une liaison ne peut exister qu'une fois, dans un sens ou dans l'autre. */
    public function after(): array
    {
        return [
            function (\Illuminate\Validation\Validator $validator) {
                [$a, $b] = [(int) $this->input('from_location_id'), (int) $this->input('to_location_id')];
                $exists = LocationLink::query()
                    ->where('from_location_id', min($a, $b))
                    ->where('to_location_id', max($a, $b))
                    ->when($this->route('location_link'), fn ($q, $link) => $q->whereKeyNot($link->id))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('to_location_id', 'Ces deux lieux sont déjà reliés.');
                }
            },
        ];
    }
}
