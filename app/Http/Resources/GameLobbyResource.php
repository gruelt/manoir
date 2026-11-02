<?php

namespace App\Http\Resources;

use App\Models\GamePlayer;
use Illuminate\Http\Request;

/** Partie vue depuis le lobby : joueurs, camps, personnages, prêts. */
class GameLobbyResource extends GameResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'players' => $this->whenLoaded('players', fn () => $this->players->map(fn (GamePlayer $p) => [
                'id' => $p->id,
                'user_id' => $p->user_id,
                'name' => $p->user?->name,
                'side' => $p->side,
                'survivor_slots' => $p->survivor_slots ?? [],
                'characters' => (object) ($p->characters ?? []),
                'ready' => $p->ready,
                'host' => $p->user_id === $this->host_user_id,
            ])->values()),
        ]);
    }
}
