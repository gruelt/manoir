<?php

namespace App\Policies;

use App\Models\Map;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;

/**
 * Catalogue du jeu : accès aux rôles « admin » ou « content.manage » en global.
 */
class MapPolicy
{
    public function viewAny(User $user): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::CONTENT_MANAGE])->where('active', true))
            ->whereNull('game_id') // le catalogue n'est pas scopé : seules les attributions globales comptent
            ->exists();
    }

    public function view(User $user, Map $map): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::CONTENT_MANAGE])->where('active', true))
            ->whereNull('game_id') // le catalogue n'est pas scopé : seules les attributions globales comptent
            ->exists();
    }

    public function create(User $user): bool
    {
        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::CONTENT_MANAGE])->where('active', true))
            ->whereNull('game_id') // le catalogue n'est pas scopé : seules les attributions globales comptent
            ->exists();
    }

    public function update(User $user, Map $map): bool
    {
        if ($map->isLocked()) {
            return false; // plateau utilisé par une partie : le dupliquer
        }

        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::CONTENT_MANAGE])->where('active', true))
            ->whereNull('game_id') // le catalogue n'est pas scopé : seules les attributions globales comptent
            ->exists();
    }

    public function delete(User $user, Map $map): bool
    {
        if ($map->isLocked()) {
            return false; // plateau utilisé par une partie : le dupliquer
        }

        return RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::ADMIN, Role::CONTENT_MANAGE])->where('active', true))
            ->whereNull('game_id') // le catalogue n'est pas scopé : seules les attributions globales comptent
            ->exists();
    }
}
