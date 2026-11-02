<?php

namespace App\Game;

/**
 * Capacités de personnages (colonne survivor_characters.ability_code).
 * Les codes sont génériques ; chaque personnage du catalogue en reçoit un à l'étape 6.
 */
final class Abilities
{
    /** Invisible quand le Tueur « sent » une zone. */
    public const UNSENSED = 'unsensed';

    /** Emprunte les passages secrets sans objet. */
    public const SECRET_PASSAGES = 'secret_passages';

    /** Inventaire illimité. */
    public const DEEP_POCKETS = 'deep_pockets';

    /** Déplacement de 3 pas au lieu de 2. */
    public const SPRINT = 'sprint';

    /** Chaque réparation compte un point de plus. */
    public const MECHANIC = 'mechanic';

    public static function has(GameState $state, string $survivor, string $ability): bool
    {
        return ($state->survivors[$survivor]['ability'] ?? null) === $ability;
    }

    public static function canUseSecretPassages(GameState $state, string $survivor): bool
    {
        return self::has($state, $survivor, self::SECRET_PASSAGES) || $state->survivorHas($survivor, ItemEffect::LIGHT);
    }

    public static function steps(GameState $state, string $survivor, GameConfig $config): int
    {
        return self::has($state, $survivor, self::SPRINT) ? $config->sprintSteps : $config->survivorSteps;
    }

    public static function inventorySize(GameState $state, string $survivor, GameConfig $config): int
    {
        return self::has($state, $survivor, self::DEEP_POCKETS) ? PHP_INT_MAX : $config->inventorySize;
    }
}
