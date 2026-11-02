<?php

namespace App\Http\Resources;

use App\Models\Card;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Card
 */
class CardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'deck' => $this->deck,
            'killer_character_id' => $this->killer_character_id,
            'speed' => $this->speed,
            'cost' => $this->cost,
            'noisy' => $this->noisy,
            'permanent' => $this->permanent,
            'unlock_level' => $this->unlock_level,
            'effect_code' => $this->effect_code,
            'params' => $this->params,
            'copies' => $this->copies,
            'active' => $this->active,
            'killer_character' => $this->whenLoaded('killerCharacter', fn () => $this->killerCharacter ? ['id' => $this->killerCharacter->id, 'name' => $this->killerCharacter->name] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
