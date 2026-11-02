<?php

namespace App\Http\Resources;

use App\Models\GamePlayer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GamePlayer
 */
class GamePlayerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'game_id' => $this->game_id,
            'user_id' => $this->user_id,
            'side' => $this->side,
            'survivor_slots' => $this->survivor_slots ?? [],
            'ready' => $this->ready,
            'user' => $this->whenLoaded('user', fn () => ['id' => $this->user->id, 'name' => $this->user->name]),
            'game' => $this->whenLoaded('game', fn () => ['id' => $this->game->id, 'name' => $this->game->name]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
