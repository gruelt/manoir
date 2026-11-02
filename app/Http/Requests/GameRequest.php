<?php

namespace App\Http\Requests;

use App\Models\Game;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Création / réglages d'une partie (nom, plateau, tueur, minuteur). */
class GameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // GamePolicy dans les controllers
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'map_id' => ['required', 'integer', Rule::exists('maps', 'id')->where('active', true)],
            'killer_character_id' => ['nullable', 'integer', Rule::exists('killer_characters', 'id')->where('active', true)],
            'turn_timer_seconds' => ['nullable', 'integer', Rule::in(array_filter(Game::TIMER_CHOICES))],
            'active' => ['boolean'],
        ];

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules = array_map(fn (array $r) => ['sometimes', ...$r], $rules);
        }

        return $rules;
    }
}
