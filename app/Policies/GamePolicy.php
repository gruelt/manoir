<?php

namespace App\Policies;

use App\Models\Game;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;

/**
 * Parties. Rôles scopés par game_id (attribués automatiquement en rejoignant),
 * ou globaux pour les administrateurs. Le droit global l'emporte toujours.
 */
class GamePolicy
{
    /** Liste de TOUTES les parties (administration). Les joueurs voient les leurs via PlayController. */
    public function viewAny(User $user): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }

    public function view(User $user, Game $game): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::GAME_VIEW])->where('active', true))
            ->where(function ($q) use ($game) {
                $q->whereNull('game_id')              // accès global
                    ->orWhere('game_id', $game->id);  // accès scopé
            })
            ->exists();
    }

    /**
     * Tout utilisateur connecté peut héberger une partie : il en devient l'hôte
     * (rôle game.manage scopé à cette partie). Exception assumée à la règle « un rôle par action ».
     */
    public function create(User $user): bool
    {
        return true;
    }

    /** Hôte de la partie (ou admin) : nom, minuteur, démarrage, exclusion. */
    public function update(User $user, Game $game): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::GAME_MANAGE])->where('active', true))
            ->where(function ($q) use ($game) {
                $q->whereNull('game_id')
                    ->orWhere('game_id', $game->id);
            })
            ->exists();
    }

    public function delete(User $user, Game $game): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::GAME_MANAGE])->where('active', true))
            ->where(function ($q) use ($game) {
                $q->whereNull('game_id')
                    ->orWhere('game_id', $game->id);
            })
            ->exists();
    }

    /** Envoyer des actions de jeu. Le moteur vérifie ensuite le camp et les personnages. */
    public function play(User $user, Game $game): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::GAME_PLAY)->where('active', true))
            ->where(function ($q) use ($game) {
                $q->whereNull('game_id')
                    ->orWhere('game_id', $game->id);
            })
            ->exists();
    }
}
