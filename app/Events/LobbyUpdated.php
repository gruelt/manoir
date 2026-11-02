<?php

namespace App\Events;

use App\Http\Resources\GameLobbyResource;
use App\Models\Game;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/** Changement dans le lobby (arrivée, camp, prêt, démarrage) sur le canal de présence. */
final class LobbyUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public Game $game) {}

    public function broadcastOn(): PresenceChannel
    {
        return new PresenceChannel("game.{$this->game->id}");
    }

    public function broadcastAs(): string
    {
        return 'lobby.updated';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return ['lobby' => GameLobbyResource::make($this->game->load('players.user', 'map'))->resolve()];
    }
}
