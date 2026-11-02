<?php

namespace App\Game\Effects;

use App\Game\Abilities;
use App\Game\Board\Board;
use App\Game\GameConfig;
use App\Game\GameEvent;
use App\Game\GameState;
use App\Game\Phase;
use App\Game\TurnContext;
use App\Game\TurnFlow;

/**
 * Effets des cartes de compétence du Tueur (colonne cards.effect_code, deck skill).
 * Codes génériques : les cartes du catalogue (étape 6) les réutilisent avec leurs paramètres.
 */
final class KillerEffect
{
    public const HASTE = 'haste';           // rapide : +N actions ce tour (params.actions, défaut 1)
    public const DREAD = 'dread';           // lente : +1 peur à chaque Survivant de la zone du Tueur
    public const BARRICADE = 'barricade';   // rapide : bloque une porte du lieu du Tueur (input "to")
    public const FEROCITY = 'ferocity';     // attaque : +N force pour cette rencontre (params.strength, défaut 2)
    public const SHADOW = 'shadow';         // spéciale : furtivité, jusqu'à N pas en secret (params.steps, défaut 3)
    public const STALK = 'stalk';           // rapide : nombre de Survivants dans une zone (input "zone"), capacité « unsensed » ignorée
    public const HOWL = 'howl';             // lente : +1 peur à chaque Survivant à N pas ou moins (params.range, défaut 2)
    public const LOCKDOWN = 'lockdown';     // rapide : bloque jusqu'à N portes du lieu du Tueur (params.doors, défaut 2)

    public const ALL = [self::HASTE, self::DREAD, self::BARRICADE, self::FEROCITY, self::SHADOW, self::STALK, self::HOWL, self::LOCKDOWN];

    /** Effets qui demandent une cible : nom du paramètre attendu dans l'entrée. */
    public const TARGETS = [self::BARRICADE => 'to', self::SHADOW => 'to', self::STALK => 'zone'];

    /**
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $input
     */
    public static function apply(TurnContext $ctx, string $effect, array $params, array $input): void
    {
        $s = $ctx->state;

        match ($effect) {
            self::HASTE => (function () use ($ctx, $s, $params) {
                $s->killer['actionsLeft'] += (int) ($params['actions'] ?? 1);
                $ctx->emit('killer.hastened', GameEvent::PUBLIC, ['actions_left' => $s->killer['actionsLeft']]);
            })(),

            self::DREAD => (function () use ($ctx, $s) {
                $zone = $ctx->board->location($s->killer['location'])['zone'];
                $ctx->emit('killer.dread', GameEvent::PUBLIC, ['zone' => $zone]);
                foreach ($s->aliveSurvivors() as $id) {
                    if ($ctx->board->location($s->survivors[$id]['location'])['zone'] === $zone) {
                        TurnFlow::addFear($ctx, $id);
                    }
                }
            })(),

            self::BARRICADE => (function () use ($ctx, $s, $input) {
                $here = $s->killer['location'];
                $to = (string) ($input['to'] ?? '');
                if ($ctx->board->linkType($here, $to) !== Board::DOOR) {
                    TurnContext::fail('not_a_door', "Pas de porte entre {$here} et {$to}.");
                }
                $door = Board::doorKey($here, $to);
                if (in_array($door, $s->blocks, true)) {
                    return; // re-bloquer une porte n'ajoute rien
                }
                if (count($s->blocks) >= $ctx->config->blockSupply) {
                    $freed = array_shift($s->blocks); // réserve vide : on reprend le plus ancien
                    $ctx->emit('block.removed', GameEvent::PUBLIC, ['door' => $freed, 'by' => 'supply']);
                }
                $s->blocks[] = $door;
                $ctx->emit('block.placed', GameEvent::PUBLIC, ['door' => $door]);
            })(),

            self::FEROCITY => (function () use ($ctx, $s, $params) {
                $s->killer['attackBonus'] += (int) ($params['strength'] ?? 2);
                $ctx->emit('killer.ferocity', GameEvent::PUBLIC, ['bonus' => $s->killer['attackBonus']]);
            })(),

            self::SHADOW => self::shadow($ctx, (int) ($params['steps'] ?? 3), $input),

            self::STALK => (function () use ($ctx, $s, $input) {
                $zone = (string) ($input['zone'] ?? '');
                if (! in_array($zone, ['red', 'blue', 'green'], true)) {
                    TurnContext::fail('unknown_zone', 'Zone attendue : red, blue ou green.');
                }
                $count = count(array_filter($s->aliveSurvivors(), fn ($id) => ! Abilities::has($s, $id, Abilities::UNSENSED)
                    && $ctx->board->location($s->survivors[$id]['location'])['zone'] === $zone));
                $ctx->emit('killer.stalked', GameEvent::PUBLIC, ['zone' => $zone, 'count' => $count]);
            })(),

            self::HOWL => (function () use ($ctx, $s, $params) {
                $range = (int) ($params['range'] ?? 2);
                $ctx->emit('killer.howled', GameEvent::PUBLIC, ['range' => $range]);
                foreach ($s->aliveSurvivors() as $id) {
                    $d = $ctx->board->distance($s->killer['location'], $s->survivors[$id]['location']);
                    if ($d !== null && $d <= $range) {
                        TurnFlow::addFear($ctx, $id);
                    }
                }
            })(),

            self::LOCKDOWN => (function () use ($ctx, $s, $params) {
                $here = $s->killer['location'];
                $doors = array_values(array_filter($ctx->board->neighbors($here), fn ($n) => $ctx->board->linkType($here, $n) === Board::DOOR
                    && ! in_array(Board::doorKey($here, $n), $s->blocks, true)));
                foreach (array_slice($doors, 0, (int) ($params['doors'] ?? 2)) as $to) {
                    if (count($s->blocks) >= $ctx->config->blockSupply) {
                        $ctx->emit('block.removed', GameEvent::PUBLIC, ['door' => array_shift($s->blocks), 'by' => 'supply']);
                    }
                    $s->blocks[] = Board::doorKey($here, $to);
                    $ctx->emit('block.placed', GameEvent::PUBLIC, ['door' => Board::doorKey($here, $to)]);
                }
            })(),

            default => TurnContext::fail('unknown_effect', "Effet de carte inconnu : {$effect}."),
        };
    }

    /**
     * Furtivité : déplacement secret, sans retirer ni franchir de blocage.
     * Remplace les actions du tour ; réapparition au début du prochain tour du Tueur.
     *
     * @param  array<string, mixed>  $input
     */
    private static function shadow(TurnContext $ctx, int $steps, array $input): void
    {
        $s = $ctx->state;
        $path = array_values(array_map('strval', (array) ($input['path'] ?? [])));

        if ($path === [] && isset($input['to'])) {
            $path = $ctx->board->shortestPath($s->killer['location'], (string) $input['to'], false, $s->blocks) ?? ['?'];
        }

        if (count($path) > $steps) {
            TurnContext::fail('invalid_path', "Chemin de 0 à {$steps} pas attendu.");
        }

        $current = $s->killer['location'];
        foreach ($path as $next) {
            if (! in_array($next, $ctx->board->neighbors($current, false, $s->blocks), true)) {
                TurnContext::fail('not_adjacent', "{$next} n'est pas accessible depuis {$current}.");
            }
            $current = $next;
        }

        $from = $s->killer['location'];
        $s->killer['location'] = $current;
        $s->killer['stealth'] = true;
        $s->killer['actionsLeft'] = 0;

        $ctx->emit('killer.vanished', GameEvent::PUBLIC, ['from' => $from]);
        $ctx->emit('killer.stealth_moved', GameEvent::KILLER, ['to' => $current, 'path' => $path]);
    }

    public static function needsTarget(?string $effect): ?string
    {
        return self::TARGETS[$effect] ?? null;
    }

    /**
     * Fenêtre de jeu d'une carte selon sa vitesse. Renvoie la raison du refus, ou null si jouable.
     */
    public static function allowedNow(GameState $s, GameConfig $config, ?string $speed): ?string
    {
        $k = $s->killer;
        $full = $k['actionsLeft'] >= $config->killerActions && ! $k['specialUsed'];

        return match (true) {
            $s->phase === Phase::EncounterAttack => $speed === 'attack' ? null : 'Seule une carte d\'attaque peut être jouée maintenant.',
            $speed === 'attack' => 'Une carte d\'attaque se joue au début d\'une rencontre.',
            $speed === 'fast' => $k['specialUsed'] ? 'Plus de carte rapide après une carte spéciale.' : null,
            $speed === 'special' => $full ? null : 'Une carte spéciale remplace les deux actions : à jouer avant toute action.',
            $speed === 'slow' => match (true) {
                $k['slowUsed'] => 'Une seule carte lente par tour.',
                $k['encounterThisTurn'] => 'Pas de carte lente après une rencontre.',
                $full => 'La carte lente se joue après les actions (ou la carte spéciale).',
                default => null,
            },
            default => 'Carte injouable.',
        };
    }
}
