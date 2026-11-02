<?php

namespace App\Events;

use App\Game\GameEvent as DomainEvent;
use App\Models\Game;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Nouvelle projection pour UN camp, sur son canal privé (game.{id}.killer ou game.{id}.survivors).
 * On envoie la projection complète : quelques Ko, et pas de bug de synchronisation.
 */
final class GameStateUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /**
     * @param  array<string, mixed>  $view  projection du camp
     * @param  list<DomainEvent>  $events  événements déjà filtrés pour ce camp
     * @param  list<array<string, mixed>>  $actions
     */
    public function __construct(
        public Game $game,
        public string $side,
        public array $view,
        public array $events,
        public array $actions,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("game.{$this->game->id}.{$this->side}");
    }

    public function broadcastAs(): string
    {
        return 'state.updated';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'version' => $this->game->version,
            'status' => $this->game->status,
            'deadline' => $this->game->turn_deadline_at?->toIso8601String(),
            'view' => $this->view,
            'events' => array_map(fn (DomainEvent $e) => $e->toArray(), $this->events),
            'actions' => $this->actions,
        ];
    }
}
