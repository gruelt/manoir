<?php

namespace App\Game;

/**
 * Phases d'une manche. Chaque commande n'est permise que dans certaines phases.
 *
 * Manche : survivors.actions → survivors.discover → killer.actions
 *          (→ encounter.attack → encounter.defender → encounter.roll → … → encounter.escape)
 */
enum Phase: string
{
    case SurvivorsActions = 'survivors.actions';
    case SurvivorsDiscover = 'survivors.discover';
    case KillerActions = 'killer.actions';
    case EncounterAttack = 'encounter.attack';
    case EncounterDefender = 'encounter.defender';
    case EncounterRoll = 'encounter.roll';
    case EncounterEscape = 'encounter.escape';
    case Finished = 'finished';

    public function side(): ?string
    {
        return match ($this) {
            self::SurvivorsActions, self::SurvivorsDiscover, self::EncounterDefender, self::EncounterRoll, self::EncounterEscape => Actor::SURVIVORS,
            self::KillerActions, self::EncounterAttack => Actor::KILLER,
            self::Finished => null,
        };
    }
}
