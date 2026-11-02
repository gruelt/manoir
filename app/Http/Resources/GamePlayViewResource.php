<?php

namespace App\Http\Resources;

use App\Models\GamePlayer;
use App\Services\GameService;
use Illuminate\Http\Request;

/**
 * Partie vue par UN joueur pendant le jeu : projection de son camp + ses actions possibles.
 * Le contexte (joueur) est passé à la construction.
 */
class GamePlayViewResource extends GameResource
{
    private ?GamePlayer $player = null;

    public function forPlayer(?GamePlayer $player): static
    {
        $this->player = $player;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'play' => app(GameService::class)->viewFor($this->resource, $this->player),
        ]);
    }
}
