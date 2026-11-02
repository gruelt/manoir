<?php

namespace App\Game;

/**
 * Événement de domaine produit par une commande.
 * La visibilité dit quel camp a le droit de le recevoir.
 */
final readonly class GameEvent
{
    public const PUBLIC = 'public';

    public const KILLER = 'killer';

    public const SURVIVORS = 'survivors';

    /** @param array<string, mixed> $payload */
    public function __construct(
        public string $type,
        public string $visibility,
        public array $payload = [],
    ) {}

    public function visibleTo(string $side): bool
    {
        return $this->visibility === self::PUBLIC || $this->visibility === $side;
    }

    /** @return array{type: string, visibility: string, payload: array<string, mixed>} */
    public function toArray(): array
    {
        return ['type' => $this->type, 'visibility' => $this->visibility, 'payload' => $this->payload];
    }
}
