<?php

namespace App\Policies;

use App\Models\GameEvent;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;

/**
 * Journal append-only : lecture seule. Un joueur lit le journal de sa partie
 * (filtré par camp dans le controller) ; l'admin global lit tout.
 */
class GameEventPolicy
{
    public function viewAny(User $user): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }

    public function view(User $user, GameEvent $gameEvent): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::GAME_VIEW])->where('active', true))
            ->where(function ($q) use ($gameEvent) {
                $q->whereNull('game_id')
                    ->orWhere('game_id', $gameEvent->game_id);
            })
            ->exists();
    }

    public function create(User $user): bool
    {
        return false; // écrit uniquement par GameService
    }

    public function update(User $user, GameEvent $gameEvent): bool
    {
        return false;
    }

    public function delete(User $user, GameEvent $gameEvent): bool
    {
        return false;
    }
}
