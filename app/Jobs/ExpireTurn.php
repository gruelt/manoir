<?php

namespace App\Jobs;

use App\Models\Game;
use App\Services\GameService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Planifié à l'échéance du tour. Sans effet si la partie a avancé entre-temps
 * (la version ne correspond plus) : pas besoin d'annuler les anciens jobs.
 */
class ExpireTurn implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $gameId,
        public int $version,
    ) {}

    public function handle(GameService $games): void
    {
        $game = Game::query()->find($this->gameId);

        if ($game) {
            $games->expire($game, $this->version);
        }
    }
}
