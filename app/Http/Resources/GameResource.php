<?php

namespace App\Http\Resources;

use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Données publiques d'une partie. Jamais l'état complet (voir GamePlayViewResource).
 *
 * @mixin Game
 */
class GameResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'active' => $this->active,
            'join_code' => $this->join_code,
            'status' => $this->status,
            'map_id' => $this->map_id,
            'killer_character_id' => $this->killer_character_id,
            'host_user_id' => $this->host_user_id,
            'version' => $this->version,
            'turn_timer_seconds' => $this->turn_timer_seconds,
            'turn_deadline_at' => $this->turn_deadline_at?->toIso8601String(),
            'winner_side' => $this->winner_side,
            'win_reason' => $this->win_reason,
            'players_count' => $this->whenCounted('players'),
            'map' => $this->whenLoaded('map', fn () => ['id' => $this->map->id, 'name' => $this->map->name, 'code' => $this->map->code]),
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
