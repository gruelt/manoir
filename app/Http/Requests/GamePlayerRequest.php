<?php

namespace App\Http\Requests;

use App\Game\Actor;
use App\Models\Game;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Rejoindre (code) ou choisir son camp / ses Survivants / prêt. */
class GamePlayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // GamePlayerPolicy dans les controllers
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return [
                'join_code' => ['required', 'string', 'size:6', Rule::exists('games', 'join_code')],
            ];
        }

        return [
            'side' => ['sometimes', 'nullable', Rule::in([Actor::KILLER, Actor::SURVIVORS])],
            'survivor_slots' => ['sometimes', 'array', 'max:3'],
            'survivor_slots.*' => ['string', Rule::in(Game::SURVIVOR_SLOTS)],
            'ready' => ['sometimes', 'boolean'],
            // Survivants : personnage par emplacement ; Tueur : personnage du Tueur.
            'characters' => ['sometimes', 'array'],
            'characters.*' => ['nullable', 'string', Rule::exists('survivor_characters', 'code')->where('active', true)],
            'killer_character_id' => ['sometimes', 'nullable', 'integer', Rule::exists('killer_characters', 'id')->where('active', true)],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('join_code')) {
            $this->merge(['join_code' => strtoupper(trim((string) $this->input('join_code')))]);
        }
    }
}
