<?php

namespace App\Game\Projection;

use App\Game\Actor;
use App\Game\GameState;
use App\Game\Phase;

/**
 * Ce que chaque camp a le droit de voir. C'est la seule sortie de l'état vers un client.
 *
 * Tueur : jamais la position d'un Survivant, sauf ceux révélés (rencontre dans son lieu,
 * panique) ; les bruits seulement une fois annoncés ; ni inventaire, ni piège, ni pétard,
 * ni découverte, ni carte secrète.
 * Survivants : tout, sauf la main et le deck du Tueur (tailles seulement) et sa position
 * pendant une furtivité.
 */
final class Projector
{
    /** @return array<string, mixed> */
    public static function for(string $side, GameState $state): array
    {
        return $side === Actor::KILLER ? self::forKiller($state) : self::forSurvivors($state);
    }

    /** @return array<string, mixed> */
    public static function forKiller(GameState $state): array
    {
        $survivors = [];
        foreach ($state->survivors as $id => $s) {
            $survivors[$id] = [
                'character' => $s['character'],
                'location' => $state->revealed[$id] ?? null,
                'health' => $s['health'],
                'fear' => $s['fear'],
            ];
        }

        // Les bruits ne sont annoncés qu'à la fin du tour des Survivants.
        $noise = in_array($state->phase, [Phase::SurvivorsActions, Phase::SurvivorsDiscover], true) ? [] : $state->noise;

        return [
            ...self::common($state),
            'side' => Actor::KILLER,
            'killer' => [
                'location' => $state->killer['location'],
                'level' => $state->killer['level'],
                'strength' => $state->killer['strength'],
                'actions_left' => $state->killer['actionsLeft'],
                'stealth' => $state->killer['stealth'],
                'special_used' => $state->killer['specialUsed'],
                'slow_used' => $state->killer['slowUsed'],
                'attack_bonus' => $state->killer['attackBonus'],
                'hand' => array_map(fn ($code) => ['code' => $code, ...($state->killerCards[$code] ?? ['name' => $code, 'effect' => null, 'speed' => null, 'cost' => 0])], $state->killer['hand']),
                'deck_size' => count($state->killer['deck']),
                'discard_size' => count($state->killer['discard']),
            ],
            'survivors' => $survivors,
            'noise' => $noise,
            'encounter' => $state->encounter === null ? null : [
                'location' => $state->encounter['location'],
                'remaining' => $state->encounter['remaining'],
                'defender' => $state->encounter['defender'],
                'escaping_count' => count($state->encounter['escaping']),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function forSurvivors(GameState $state): array
    {
        $survivors = [];
        foreach ($state->survivors as $id => $s) {
            $survivors[$id] = [
                'character' => $s['character'],
                'location' => $s['location'],
                'health' => $s['health'],
                'fear' => $s['fear'],
                'items' => $s['items'],
                'acted' => $s['acted'],
                'ability' => $s['ability'],
                'revealed' => isset($state->revealed[$id]),
            ];
        }

        return [
            ...self::common($state),
            'side' => Actor::SURVIVORS,
            'trap' => $state->trap,
            'firecrackers' => $state->firecrackers,
            'secret_map' => $state->secretMap,
            'discovering' => $state->discovering,
            'items' => array_map(fn ($c) => ['name' => $c['name'] ?? null, 'effect' => $c['effect'], 'permanent' => $c['permanent']], $state->itemCards),
            'killer' => [
                // Pendant une furtivité, les Survivants ne savent pas où il est.
                'location' => $state->killer['stealth'] ? null : $state->killer['location'],
                'stealth' => $state->killer['stealth'],
                'level' => $state->killer['level'],
                'strength' => $state->killer['strength'],
                'actions_left' => $state->killer['actionsLeft'],
                'hand_size' => count($state->killer['hand']),
                'deck_size' => count($state->killer['deck']),
            ],
            'survivors' => $survivors,
            'noise' => $state->noise,
            'encounter' => $state->encounter,
        ];
    }

    /** @return array<string, mixed> */
    private static function common(GameState $state): array
    {
        return [
            'round' => $state->round,
            'phase' => $state->phase->value,
            'winner' => $state->winner,
            'win_reason' => $state->winReason,
            'keys' => $state->keys,
            'repair' => $state->repair,
            'rescue' => $state->rescue,
            'blocks' => $state->blocks,
            'search_deck_size' => count($state->searchDeck),
            'discover_deck_size' => count($state->discoverDeck),
            'sequence' => $state->sequence,
        ];
    }
}
