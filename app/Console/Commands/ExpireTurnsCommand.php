<?php

namespace App\Console\Commands;

use App\Models\Game;
use App\Services\GameService;
use Illuminate\Console\Command;

/**
 * Filet de sécurité du minuteur (si un job a été perdu) : lancé chaque minute par le scheduler.
 */
class ExpireTurnsCommand extends Command
{
    protected $signature = 'games:expire-turns';

    protected $description = 'Joue les choix par défaut des parties dont le tour a expiré';

    public function handle(GameService $games): int
    {
        $count = 0;

        Game::query()
            ->where('status', Game::PLAYING)
            ->whereNotNull('turn_deadline_at')
            ->where('turn_deadline_at', '<=', now()->subSeconds(5))
            ->each(function (Game $game) use ($games, &$count) {
                $count += $games->expire($game, $game->version) ? 1 : 0;
            });

        $this->info("{$count} tour(s) expiré(s) traité(s).");

        return self::SUCCESS;
    }
}
