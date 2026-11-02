<?php

namespace App\Http\Requests;

use App\Game\Board\BoardValidator;
use App\Models\Map;
use App\Services\MapLayoutWriter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Règles de validation partagées par MapController et Api\ApiMapController.
 * L'autorisation est faite dans les controllers via MapPolicy.
 */
class MapRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/', Rule::unique('maps', 'code')->ignore($this->route('map'))],
            'description' => ['nullable', 'string', 'max:5000'],
            'width' => ['required', 'integer', 'min:200', 'max:4000'],
            'height' => ['required', 'integer', 'min:200', 'max:4000'],
            'active' => ['boolean'],
        ];

        // En mise à jour, tous les champs sont facultatifs (PATCH partiel côté API).
        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules = array_map(fn (array $r) => ['sometimes', ...$r], $rules);
        }

        return $rules;
    }

    /** Un plateau ne peut être activé que s'il passe la validation du moteur. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->boolean('active')) {
                    return;
                }

                $map = $this->route('map');
                $errors = $map instanceof Map
                    ? (new BoardValidator)->validate(MapLayoutWriter::boardFromMap($map))
                    : ['Un nouveau plateau est vide : dessine-le dans l\'éditeur avant de l\'activer.'];

                foreach ($errors as $error) {
                    $validator->errors()->add('active', $error);
                }
            },
        ];
    }
}
