<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;

/**
 * Gestion des attributions de rôles.
 *
 * - Admin global (game_id NULL) : toutes les attributions.
 * - Hôte d'une partie (game.manage scopé à la partie X) : peut voir les
 *   attributions de la partie X uniquement. La création/suppression
 *   d'attributions de partie est faite par le serveur (rejoindre, exclure),
 *   pas via ce CRUD.
 * - Toujours le droit le plus large : une ligne globale prime sur une ligne scopée.
 */
class RoleUserPolicy
{
    public function viewAny(User $user): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }

    public function view(User $user, RoleUser $roleUser): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->where(function ($q) use ($roleUser) {
                // Admin global : accès à tout.
                $q->where(function ($q) {
                    $q->whereHas('role', fn ($r) => $r->where('name', Role::ADMIN)->where('active', true))
                        ->whereNull('game_id');
                });

                // Hôte : accès aux attributions de sa partie (global si game_id NULL).
                if ($roleUser->game_id !== null) {
                    $q->orWhere(function ($q) use ($roleUser) {
                        $q->whereHas('role', fn ($r) => $r->where('name', Role::GAME_MANAGE)->where('active', true))
                            ->where(function ($q) use ($roleUser) {
                                $q->whereNull('game_id')                    // accès global
                                    ->orWhere('game_id', $roleUser->game_id); // accès scopé
                            });
                    });
                }
            })
            ->exists();
    }

    public function create(User $user): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }

    public function update(User $user, RoleUser $roleUser): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }

    public function delete(User $user, RoleUser $roleUser): bool
    {
        // Un admin ne peut pas retirer sa propre attribution admin globale.
        if ($roleUser->user_id === $user->id && $roleUser->game_id === null
            && $roleUser->role()->where('name', Role::ADMIN)->exists()) {
            return false;
        }

        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }
}
