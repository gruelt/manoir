<?php

namespace App\Game;

use App\Game\Board\Board;
use App\Game\Random\SeededRandom;

/**
 * Ce qu'une commande manipule : une COPIE de l'état, le plateau, la config,
 * le hasard déterministe et la liste des événements produits.
 */
final class TurnContext
{
    /** @var list<GameEvent> */
    public array $events = [];

    private SeededRandom $random;

    public function __construct(
        public GameState $state,
        public readonly Board $board,
        public readonly GameConfig $config,
        string $seed,
    ) {
        $this->random = new SeededRandom($seed, $state->rngCounter);
    }

    /** @param array<string, mixed> $payload */
    public function emit(string $type, string $visibility, array $payload = []): void
    {
        $this->state->sequence++;
        $this->events[] = new GameEvent($type, $visibility, ['seq' => $this->state->sequence, ...$payload]);
    }

    public function roll(int $min, int $max): int
    {
        $value = $this->random->int($min, $max);
        $this->state->rngCounter = $this->random->counter();

        return $value;
    }

    /**
     * @template T
     *
     * @param  list<T>  $items
     * @return list<T>
     */
    public function shuffle(array $items): array
    {
        $items = $this->random->shuffle($items);
        $this->state->rngCounter = $this->random->counter();

        return $items;
    }

    public static function fail(string $reason, string $message): never
    {
        throw new IllegalAction($reason, $message);
    }
}
