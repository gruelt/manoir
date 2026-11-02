<?php

namespace App\Policies;

use App\Models\GamePlayer;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;

/**
 * Participations. Un joueur gère la sienne ; l'hôte (game.manage scopé) ou un admin gère toutes
 * celles de la partie. Rejoindre se fait avec le code d'invitation (create ouvert à tous).
 */
class GamePlayerPolicy
{
    public function viewAny(User $user): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }

    public function view(User $user, GamePlayer $gamePlayer): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::GAME_VIEW])->where('active', true))
            ->where(function ($q) use ($gamePlayer) {
                $q->whereNull('game_id')
                    ->orWhere('game_id', $gamePlayer->game_id);
            })
            ->exists();
    }

    /** Rejoindre une partie : il suffit d'en connaître le code. */
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, GamePlayer $gamePlayer): bool
    {
        if ($gamePlayer->user_id === $user->id) {
            return true;
        }

        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::GAME_MANAGE])->where('active', true))
            ->where(function ($q) use ($gamePlayer) {
                $q->whereNull('game_id')
                    ->orWhere('game_id', $gamePlayer->game_id);
            })
            ->exists();
    }

    public function delete(User $user, GamePlayer $gamePlayer): bool
    {
        if ($gamePlayer->user_id === $user->id) {
            return true;
        }

        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::GAME_MANAGE])->where('active', true))
            ->where(function ($q) use ($gamePlayer) {
                $q->whereNull('game_id')
                    ->orWhere('game_id', $gamePlayer->game_id);
            })
            ->exists();
    }
}
