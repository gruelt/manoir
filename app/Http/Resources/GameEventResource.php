<?php

namespace App\Http\Resources;

use App\Models\GameEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GameEvent
 */
class GameEventResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'game_id' => $this->game_id,
            'sequence' => $this->sequence,
            'version' => $this->version,
            'type' => $this->type,
            'visibility' => $this->visibility,
            'actor_user_id' => $this->actor_user_id,
            'payload' => $this->payload,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
