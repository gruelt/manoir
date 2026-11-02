<?php

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function (User $user, int $id) {
    return $user->id === $id;
});

/*
 * Canal de présence d'une partie : lobby, joueurs connectés.
 * Autorisé si l'utilisateur a le rôle game.view sur cette partie, ou en global (admin).
 */
Broadcast::channel('game.{gameId}', function (User $user, int $gameId) {
    $allowed = RoleUser::query()
        ->where('user_id', $user->id)
        ->whereHas('role', fn ($q) => $q->where('name', Role::GAME_VIEW)->where('active', true))
        ->where(function ($q) use ($gameId) {
            $q->whereNull('game_id')            // accès global
                ->orWhere('game_id', $gameId);  // accès scopé
        })
        ->exists();

    return $allowed ? ['id' => $user->id, 'name' => $user->name] : false;
});

/*
 * Canaux privés par camp : chacun ne reçoit que SA projection.
 * Il faut le rôle game.view sur la partie ET être inscrit dans ce camp.
 * Un admin global n'y a pas accès (il suit la partie via le journal) : personne ne voit les deux camps.
 */
foreach (['killer', 'survivors'] as $side) {
    Broadcast::channel("game.{gameId}.{$side}", function (User $user, int $gameId) use ($side) {
        $canView = RoleUser::query()
            ->where('user_id', $user->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::GAME_VIEW)->where('active', true))
            ->where(fn ($q) => $q->whereNull('game_id')->orWhere('game_id', $gameId))
            ->exists();

        return $canView && \App\Models\GamePlayer::query()
            ->where('game_id', $gameId)
            ->where('user_id', $user->id)
            ->where('side', $side)
            ->exists();
    });
}
