<?php

namespace App\Http\Resources;

use App\Models\KillerCharacter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin KillerCharacter
 */
class KillerCharacterResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'base_strength' => $this->base_strength,
            'stealth_steps' => $this->stealth_steps,
            'levels' => $this->levels,
            'active' => $this->active,
            'cards_count' => $this->whenCounted('cards'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
