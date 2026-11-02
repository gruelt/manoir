<?php

namespace App\Game;

/** Résultat d'une commande acceptée : nouvel état + événements produits. */
final readonly class Result
{
    /** @param list<GameEvent> $events */
    public function __construct(
        public GameState $state,
        public array $events,
    ) {}

    /** @return list<GameEvent> */
    public function eventsFor(string $side): array
    {
        return array_values(array_filter($this->events, fn (GameEvent $e) => $e->visibleTo($side)));
    }
}
