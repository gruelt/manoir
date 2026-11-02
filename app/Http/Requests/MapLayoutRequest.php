<?php

namespace App\Http\Requests;

use App\Models\Location;
use App\Models\LocationLink;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Plateau complet envoyé par l'éditeur : lieux + liaisons exprimées par codes.
 * La validation de forme est faite ici ; la jouabilité par BoardValidator.
 */
class MapLayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // policy appelée dans ApiMapController
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'locations' => ['present', 'array', 'max:200'],
            'locations.*.id' => ['nullable', 'integer'],
            'locations.*.code' => ['required', 'string', 'max:10', 'distinct', 'not_regex:/^~/'],
            'locations.*.name' => ['required', 'string', 'max:255'],
            'locations.*.zone' => ['required', Rule::in(Location::ZONES)],
            'locations.*.is_item_location' => ['boolean'],
            'locations.*.is_radio' => ['boolean'],
            'locations.*.exit_type' => ['nullable', Rule::in(Location::EXIT_TYPES)],
            'locations.*.x' => ['required', 'integer', 'min:0', 'max:4000'],
            'locations.*.y' => ['required', 'integer', 'min:0', 'max:4000'],

            'links' => ['present', 'array', 'max:1000'],
            'links.*.from' => ['required', 'string', 'max:10'],
            'links.*.to' => ['required', 'string', 'max:10', 'different:links.*.from'],
            'links.*.type' => ['required', Rule::in(LocationLink::TYPES)],
        ];
    }

    /** Une liaison ne peut viser que des lieux présents dans le même envoi. */
    public function after(): array
    {
        return [
            function ($validator) {
                $codes = collect($this->input('locations', []))->pluck('code')->all();

                foreach ($this->input('links', []) as $i => $link) {
                    foreach (['from', 'to'] as $end) {
                        if (isset($link[$end]) && ! in_array($link[$end], $codes, true)) {
                            $validator->errors()->add("links.{$i}.{$end}", "Liaison vers un lieu inconnu : {$link[$end]}.");
                        }
                    }
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'locations.*.code' => 'code de lieu',
            'locations.*.name' => 'nom de lieu',
        ];
    }
}
