<?php

namespace App\Game;

/**
 * Qui envoie une commande : le camp, et pour les Survivants les personnages contrôlés.
 * Un joueur peut contrôler plusieurs Survivants (parties à 2 ou 3 joueurs).
 */
final readonly class Actor
{
    public const KILLER = 'killer';

    public const SURVIVORS = 'survivors';

    /** @param list<string> $survivors */
    public function __construct(
        public string $side,
        public array $survivors = [],
    ) {}

    public static function killer(): self
    {
        return new self(self::KILLER);
    }

    /** @param list<string> $survivors */
    public static function survivors(array $survivors = ['S1', 'S2', 'S3']): self
    {
        return new self(self::SURVIVORS, $survivors);
    }

    public function controls(string $survivor): bool
    {
        return $this->side === self::SURVIVORS && in_array($survivor, $this->survivors, true);
    }
}
