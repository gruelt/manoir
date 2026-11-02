<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GameFeedback;
use App\Models\KillerCharacter;

/**
 * Statistiques d'équilibrage sur les parties terminées : taux de victoire par Tueur,
 * durée, raisons de fin et ressenti des joueurs.
 */
final class GameStats
{
    /** @return array<string, mixed> */
    public static function compute(): array
    {
        $games = Game::query()->where('status', Game::FINISHED)->get(['id', 'killer_character_id', 'winner_side', 'win_reason', 'state', 'started_at', 'finished_at']);
        $feedback = GameFeedback::query()->get(['game_id', 'side', 'rating', 'balance'])->groupBy('game_id');
        $killers = KillerCharacter::query()->pluck('name', 'id');

        $byKiller = $games->groupBy(fn (Game $g) => $g->killer_character_id ?? 0)->map(function ($group, $killerId) use ($killers, $feedback) {
            $votes = $group->flatMap(fn (Game $g) => $feedback->get($g->id, collect()));

            return [
                'killer' => $killers[$killerId] ?? 'Tueur générique',
                'games' => $group->count(),
                'killer_win_rate' => round(100 * $group->where('winner_side', 'killer')->count() / max(1, $group->count())),
                'avg_rounds' => round($group->avg(fn (Game $g) => $g->state['round'] ?? 0), 1),
                'avg_minutes' => round($group->filter(fn (Game $g) => $g->started_at && $g->finished_at)
                    ->avg(fn (Game $g) => $g->started_at->diffInMinutes($g->finished_at)) ?? 0),
                'avg_rating' => $votes->isEmpty() ? null : round($votes->avg('rating'), 1),
                'balance' => [
                    'killer_too_strong' => $votes->where('balance', 'killer_too_strong')->count(),
                    'balanced' => $votes->where('balance', 'balanced')->count(),
                    'survivors_too_strong' => $votes->where('balance', 'survivors_too_strong')->count(),
                ],
            ];
        })->sortByDesc('games')->values();

        return [
            'total' => $games->count(),
            'playing' => Game::query()->where('status', Game::PLAYING)->count(),
            'by_killer' => $byKiller,
            'reasons' => $games->countBy('win_reason')->sortDesc(),
            'feedback_count' => $feedback->flatten()->count(),
        ];
    }
}
