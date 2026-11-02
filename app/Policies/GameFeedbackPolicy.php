<?php

namespace App\Policies;

use App\Models\GameFeedback;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;

/**
 * Avis des joueurs. Un joueur dépose et modifie le sien (sur une partie dont il a game.view) ;
 * l'admin global lit et supprime tout.
 */
class GameFeedbackPolicy
{
    public function viewAny(User $user): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }

    public function view(User $user, GameFeedback $gameFeedback): bool
    {
        if ($gameFeedback->user_id === $user->id) {
            return true;
        }

        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }

    /** La partie visée est contrôlée dans le controller (joueur de la partie, partie terminée). */
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, GameFeedback $gameFeedback): bool
    {
        return $gameFeedback->user_id === $user->id;
    }

    public function delete(User $user, GameFeedback $gameFeedback): bool
    {
        if ($gameFeedback->user_id === $user->id) {
            return true;
        }

        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }
}
