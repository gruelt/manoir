<?php

namespace App\Game;

/**
 * Paramètres réglables d'une partie (équilibrage).
 * Les valeurs par défaut sont un point de départ, à ajuster après les premières parties.
 */
final readonly class GameConfig
{
    /**
     * @param  list<int>  $defenseDieFaces  faces d'un dé de défense (dé maison à 6 faces)
     */
    public function __construct(
        public int $survivorSteps = 2,
        public int $killerActions = 2,
        public int $inventorySize = 3,
        public int $keysToEscape = 5,
        public int $survivorHealth = 2,
        public int $defenseDice = 4,
        public array $defenseDieFaces = [0, 0, 1, 1, 2, 3],
        public int $repelDiscard = 2,
        public int $killerDraw = 3,
        public int $handLimit = 5,
        public int $startingHand = 2,
        public int $maxStrength = 10,
        public int $maxFear = 2,             // un jeton de plus = bruit + position révélée
        public int $repairNeeded = 5,
        public int $rescueRounds = 5,        // manches à tenir une fois la radio réparée
        public int $blockSupply = 14,
        public int $discoverDraw = 2,
        public int $trapBonus = 2,
        public int $sprintSteps = 3,         // capacité « sprint »
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * Les clés inconnues sont ignorées : une partie enregistrée avant l'ajout d'un paramètre
     * reprend la valeur par défaut de ce paramètre.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $names = array_map(fn (\ReflectionParameter $p) => $p->getName(), (new \ReflectionMethod(self::class, '__construct'))->getParameters());

        return new self(...array_intersect_key($data, array_flip($names)));
    }
}
