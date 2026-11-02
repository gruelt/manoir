<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;

/**
 * Les rôles sont des données globales : seule une attribution du rôle
 * « admin » SANS scope (game_id NULL) donne accès. Un admin scopé à une
 * partie n'a aucun droit ici.
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }

    public function view(User $user, Role $role): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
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

    public function update(User $user, Role $role): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }

    public function delete(User $user, Role $role): bool
    {
        // Le rôle admin lui-même ne peut pas être supprimé (on se fermerait la porte).
        if ($role->name === Role::ADMIN) {
            return false;
        }

        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN)->where('active', true))
            ->whereNull('game_id')
            ->exists();
    }
}
