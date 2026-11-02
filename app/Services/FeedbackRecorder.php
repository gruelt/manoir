<?php

namespace App\Services;

use App\Game\IllegalAction;
use App\Models\Game;
use App\Models\GameFeedback;
use App\Models\User;

/** Enregistre (ou remplace) l'avis d'un joueur sur une partie terminée. */
final class FeedbackRecorder
{
    /** @param array{rating: int, balance: string, comment?: string|null} $data */
    public static function record(Game $game, User $user, array $data): GameFeedback
    {
        $player = $game->players()->where('user_id', $user->id)->first();

        if ($player === null || $player->side === null) {
            throw new IllegalAction('not_a_player', 'Seuls les joueurs de la partie peuvent donner leur avis.');
        }

        if ($game->status !== Game::FINISHED) {
            throw new IllegalAction('not_finished', 'L\'avis se donne une fois la partie terminée.');
        }

        return GameFeedback::query()->updateOrCreate(
            ['game_id' => $game->id, 'user_id' => $user->id],
            ['side' => $player->side, 'rating' => $data['rating'], 'balance' => $data['balance'], 'comment' => $data['comment'] ?? null],
        );
    }
}
