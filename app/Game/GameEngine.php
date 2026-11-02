<?php

namespace App\Game;

use App\Game\Board\Board;
use App\Game\Commands\Command;
use App\Game\Commands\EncounterAttack;
use App\Game\Commands\EncounterChooseDefender;
use App\Game\Commands\EncounterEscape;
use App\Game\Commands\EncounterRoll;
use App\Game\Commands\KillerEndTurn;
use App\Game\Commands\KillerMove;
use App\Game\Commands\KillerPlayCard;
use App\Game\Commands\KillerSearch;
use App\Game\Commands\KillerSense;
use App\Game\Commands\SurvivorMove;
use App\Game\Commands\SurvivorPass;
use App\Game\Commands\SurvivorRemoveBlock;
use App\Game\Commands\SurvivorRemoveFear;
use App\Game\Commands\SurvivorRepair;
use App\Game\Commands\SurvivorsDiscover;
use App\Game\Commands\SurvivorSearch;
use App\Game\Commands\SurvivorsEndTurn;
use App\Game\Commands\SurvivorUseItem;
use App\Game\Effects\KillerEffect;
use InvalidArgumentException;

/**
 * Point d'entrée du moteur de règles. PHP pur : ni Eloquent, ni HTTP.
 *
 *   $state  = $engine->start($setup);
 *   $result = $engine->handle($state, ['type' => 'survivor.move', 'survivor' => 'S1', 'to' => 'B2'], Actor::survivors());
 *
 * handle() ne modifie jamais l'état reçu : il travaille sur une copie et la renvoie.
 */
final class GameEngine
{
    /** @var array<string, class-string<Command>> */
    public const COMMANDS = [
        'survivor.move' => SurvivorMove::class,
        'survivor.search' => SurvivorSearch::class,
        'survivor.repair' => SurvivorRepair::class,
        'survivor.remove_fear' => SurvivorRemoveFear::class,
        'survivor.remove_block' => SurvivorRemoveBlock::class,
        'survivor.use_item' => SurvivorUseItem::class,
        'survivor.pass' => SurvivorPass::class,
        'survivors.end_turn' => SurvivorsEndTurn::class,
        'survivors.discover' => SurvivorsDiscover::class,
        'killer.move' => KillerMove::class,
        'killer.search' => KillerSearch::class,
        'killer.sense' => KillerSense::class,
        'killer.play_card' => KillerPlayCard::class,
        'killer.end_turn' => KillerEndTurn::class,
        'encounter.attack' => EncounterAttack::class,
        'encounter.choose_defender' => EncounterChooseDefender::class,
        'encounter.roll' => EncounterRoll::class,
        'encounter.escape' => EncounterEscape::class,
    ];

    public function __construct(
        private readonly Board $board,
        private readonly string $seed,
        private readonly GameConfig $config = new GameConfig,
    ) {}

    public function board(): Board
    {
        return $this->board;
    }

    public function config(): GameConfig
    {
        return $this->config;
    }

    /**
     * Mise en place d'une partie.
     *
     * survivors : id (S1, S2, S3) => code de personnage, ou ['character' => …, 'ability' => …]
     * killer.cards : code => ['effect', 'speed', 'cost', 'params'] (cartes sans effet : inertes)
     * search_deck / discover_deck : ['code', 'effect' (ou 'type' => 'key'), 'noisy', 'permanent', 'params']
     *
     * @param  array<string, mixed>  $setup
     */
    public function start(array $setup): GameState
    {
        $mainExit = $this->board->codesWhere(fn ($l) => $l['exit'] === 'main')[0] ?? null;
        $hiddenExit = $this->board->codesWhere(fn ($l) => $l['exit'] === 'hidden')[0] ?? null;

        if ($mainExit === null || $hiddenExit === null) {
            throw new InvalidArgumentException('Le plateau doit avoir une sortie principale et une sortie cachée.');
        }

        $state = new GameState;
        $ctx = new TurnContext($state, $this->board, $this->config, $this->seed);

        // Les Survivants entrent par la sortie principale, le Tueur rôde à la sortie cachée.
        foreach ($setup['survivors'] as $id => $who) {
            $who = is_array($who) ? $who : ['character' => $who];
            $state->survivors[$id] = [
                'character' => $who['character'] ?? null,
                'ability' => $who['ability'] ?? null,
                'location' => $mainExit,
                'health' => $this->config->survivorHealth,
                'fear' => 0,
                'items' => [],
                'acted' => false,
            ];
        }

        $state->killer = [
            'location' => $hiddenExit,
            'level' => 1,
            'strength' => $setup['killer']['strength'],
            'actionsLeft' => 0,
            'hand' => [],
            'deck' => $ctx->shuffle($setup['killer']['deck']),
            'discard' => [],
            'stealth' => false,
            'specialUsed' => false,
            'slowUsed' => false,
            'encounterThisTurn' => false,
            'attackBonus' => 0,
            // Cartes ajoutées au deck quand le Tueur atteint ce niveau : niveau => codes.
            'locked' => $setup['killer']['locked'] ?? [],
        ];

        foreach ($setup['killer']['cards'] ?? [] as $code => $card) {
            $state->killerCards[$code] = [
                'name' => $card['name'] ?? $code,
                'effect' => $card['effect'] ?? null,
                'speed' => $card['speed'] ?? null,
                'cost' => (int) ($card['cost'] ?? 0),
                'params' => $card['params'] ?? [],
            ];
        }

        $state->searchDeck = $ctx->shuffle($this->registerItems($state, $setup['search_deck'] ?? []));
        $state->discoverDeck = $ctx->shuffle($this->registerItems($state, $setup['discover_deck'] ?? []));

        for ($i = 0; $i < $this->config->startingHand && $state->killer['deck'] !== []; $i++) {
            $state->killer['hand'][] = array_shift($state->killer['deck']);
        }

        // Objets de départ des personnages.
        foreach ($setup['starting_items'] ?? [] as $id => $codes) {
            foreach ($this->registerItems($state, $codes) as $code) {
                $state->survivors[$id]['items'][] = $code;
            }
        }

        return $state;
    }

    /**
     * Applique une commande. Lève IllegalAction si elle est refusée ; l'état d'entrée reste intact.
     *
     * @param  array<string, mixed>  $input
     */
    public function handle(GameState $state, array $input, Actor $actor): Result
    {
        $command = $this->resolve((string) ($input['type'] ?? ''));

        if ($state->isOver()) {
            throw new IllegalAction('game_over', 'La partie est terminée.');
        }

        if ($actor->side !== $command->side()) {
            throw new IllegalAction('wrong_side', 'Ce n\'est pas une action de ton camp.');
        }

        if (! in_array($state->phase, $command->phases(), true)) {
            throw new IllegalAction('wrong_phase', "Action impossible pendant la phase « {$state->phase->value} ».");
        }

        $ctx = new TurnContext(clone $state, $this->board, $this->config, $this->seed);
        $command->handle($ctx, $input, $actor);

        return new Result($ctx->state, $ctx->events);
    }

    /**
     * Actions acceptées pour ce camp dans l'état actuel, avec les choix possibles
     * (destinations, cibles, zones, cartes…). Le front n'affiche que celles-ci.
     *
     * @return list<array<string, mixed>>
     */
    public function availableActions(GameState $state, Actor $actor): array
    {
        if ($state->isOver() || $state->phase->side() !== $actor->side) {
            return [];
        }

        return match ($state->phase) {
            Phase::SurvivorsActions => $this->survivorActions($state, $actor),
            Phase::SurvivorsDiscover => $this->discoverActions($state, $actor),
            Phase::KillerActions, Phase::EncounterAttack => $this->killerActions($state),
            Phase::EncounterDefender => array_values(array_map(
                fn ($id) => ['type' => 'encounter.choose_defender', 'survivor' => $id],
                array_values(array_intersect($state->encounter['remaining'], $actor->survivors)),
            )),
            Phase::EncounterRoll => $actor->controls($state->encounter['defender'])
                ? [['type' => 'encounter.roll', 'items' => array_values(array_filter(
                    $state->survivors[$state->encounter['defender']]['items'],
                    fn ($code) => $state->itemEffect($code) === ItemEffect::DEFENSE,
                ))]]
                : [],
            Phase::EncounterEscape => array_values(array_map(fn ($id) => [
                'type' => 'encounter.escape',
                'survivor' => $id,
                'destinations' => $this->board->neighbors($state->survivors[$id]['location'], false, $state->blocks),
            ], array_values(array_intersect($state->encounter['escaping'], $actor->survivors)))),
            Phase::Finished => [],
        };
    }

    /** @return list<array<string, mixed>> */
    private function survivorActions(GameState $s, Actor $actor): array
    {
        $actions = [];

        foreach ($actor->survivors as $id) {
            if (! isset($s->survivors[$id]) || $s->survivors[$id]['health'] <= 0 || $s->survivors[$id]['acted']) {
                continue;
            }

            $here = $s->survivors[$id]['location'];
            $place = $this->board->location($here);
            $killerHere = ! $s->killer['stealth'] && $s->killer['location'] === $here;

            $actions[] = [
                'type' => 'survivor.move',
                'survivor' => $id,
                'destinations' => $this->reachable($here, Abilities::steps($s, $id, $this->config), $s->blocks, Abilities::canUseSecretPassages($s, $id)),
            ];

            if ($place['item'] && ! $killerHere && $s->searchDeck !== []) {
                $actions[] = ['type' => 'survivor.search', 'survivor' => $id];
            }

            if ($place['radio'] && ! $killerHere && ! $s->repairedThisRound && $s->rescue === null) {
                $actions[] = ['type' => 'survivor.repair', 'survivor' => $id];
            }

            if ($s->survivors[$id]['fear'] > 0) {
                $actions[] = ['type' => 'survivor.remove_fear', 'survivor' => $id];
            }

            $blocked = array_values(array_filter(
                $this->board->neighbors($here, false),
                fn ($n) => in_array(Board::doorKey($here, $n), $s->blocks, true),
            ));
            if ($blocked !== []) {
                $actions[] = ['type' => 'survivor.remove_block', 'survivor' => $id, 'destinations' => $blocked];
            }

            foreach (array_unique($s->survivors[$id]['items']) as $code) {
                $effect = $s->itemEffect($code);
                $action = ['type' => 'survivor.use_item', 'survivor' => $id, 'item' => $code, 'effect' => $effect];

                if ($effect === ItemEffect::BANDAGE || $effect === ItemEffect::CALM) {
                    $targets = array_values(array_filter($s->survivorsAt($here), fn ($t) => $effect === ItemEffect::BANDAGE
                        ? $s->survivors[$t]['health'] < $this->config->survivorHealth
                        : $s->survivors[$t]['fear'] > 0));
                    if ($targets !== []) {
                        $actions[] = [...$action, 'targets' => $targets];
                    }
                } elseif ($effect === ItemEffect::FIRECRACKER) {
                    $actions[] = [...$action, 'destinations' => [$here, ...$this->board->neighbors($here)]];
                } elseif ($effect === ItemEffect::TRAP) {
                    $actions[] = $action;
                }
            }

            $actions[] = ['type' => 'survivor.pass', 'survivor' => $id];
        }

        if (array_filter($s->aliveSurvivors(), fn ($id) => ! $s->survivors[$id]['acted']) === []) {
            $actions[] = ['type' => 'survivors.end_turn'];
        }

        return $actions;
    }

    /** @return list<array<string, mixed>> */
    private function discoverActions(GameState $s, Actor $actor): array
    {
        if ($s->discovering === null) {
            return array_values(array_map(
                fn ($id) => ['type' => 'survivors.discover', 'survivor' => $id],
                array_values(array_intersect($s->aliveSurvivors(), $actor->survivors)),
            ));
        }

        if (! $actor->controls($s->discovering['survivor'])) {
            return [];
        }

        return [[
            'type' => 'survivors.discover',
            'survivor' => $s->discovering['survivor'],
            'cards' => $s->discovering['cards'],
            'choices' => array_keys($s->discovering['cards']),
        ]];
    }

    /** @return list<array<string, mixed>> */
    private function killerActions(GameState $s): array
    {
        $actions = [];
        $k = $s->killer;
        $hand = array_values(array_unique($k['hand']));

        foreach ($hand as $code) {
            $card = $s->killerCards[$code] ?? null;
            if (! $card || $card['effect'] === null || count($k['hand']) - 1 < $card['cost']
                || KillerEffect::allowedNow($s, $this->config, $card['speed']) !== null) {
                continue;
            }

            $action = ['type' => 'killer.play_card', 'card' => $code, 'effect' => $card['effect'], 'speed' => $card['speed'], 'cost' => $card['cost']];

            if ($card['effect'] === KillerEffect::BARRICADE) {
                $doors = array_values(array_filter(
                    $this->board->neighbors($k['location']),
                    fn ($n) => $this->board->linkType($k['location'], $n) === Board::DOOR,
                ));
                if ($doors === []) {
                    continue;
                }
                $action['destinations'] = $doors;
            }

            if ($card['effect'] === KillerEffect::STALK) {
                $action['zones'] = ['red', 'blue', 'green'];
            }

            if ($card['effect'] === KillerEffect::SHADOW) {
                $action['destinations'] = [$k['location'], ...$this->reachable($k['location'], (int) ($card['params']['steps'] ?? 3), $s->blocks, false)];
            }

            $actions[] = $action;
        }

        if ($s->phase === Phase::EncounterAttack) {
            $actions[] = ['type' => 'encounter.attack'];

            return $actions;
        }

        if ($k['actionsLeft'] > 0) {
            $actions[] = ['type' => 'killer.move', 'destinations' => $this->board->neighbors($k['location'])];
            $actions[] = ['type' => 'killer.search'];
            $actions[] = ['type' => 'killer.sense', 'zones' => ['red', 'blue', 'green']];
        }

        $actions[] = ['type' => 'killer.end_turn'];

        return $actions;
    }

    private function resolve(string $type): Command
    {
        $class = self::COMMANDS[$type] ?? throw new IllegalAction('unknown_command', "Commande inconnue : {$type}.");

        return new $class;
    }

    /**
     * Enregistre les objets d'un deck et renvoie la liste de leurs codes.
     *
     * @param  list<array<string, mixed>|string>  $cards
     * @return list<string>
     */
    private function registerItems(GameState $state, array $cards): array
    {
        $codes = [];

        foreach ($cards as $card) {
            $card = is_array($card) ? $card : ['code' => $card];
            $effect = $card['effect'] ?? (($card['type'] ?? null) === 'key' ? ItemEffect::KEY : null);

            $state->itemCards[$card['code']] ??= [
                'name' => $card['name'] ?? $card['code'],
                'type' => $effect === ItemEffect::KEY ? 'key' : 'item',
                'noisy' => (bool) ($card['noisy'] ?? false),
                'effect' => $effect,
                'permanent' => (bool) ($card['permanent'] ?? false),
                'params' => $card['params'] ?? [],
            ];
            $codes[] = (string) $card['code'];
        }

        return $codes;
    }

    /**
     * Lieux atteignables en 1 à $steps pas (hors lieu de départ).
     *
     * @param  list<string>  $blocks
     * @return list<string>
     */
    private function reachable(string $from, int $steps, array $blocks, bool $secret): array
    {
        $seen = [$from => 0];
        $frontier = [$from];

        for ($d = 1; $d <= $steps; $d++) {
            $next = [];
            foreach ($frontier as $code) {
                foreach ($this->board->neighbors($code, $secret, $blocks) as $n) {
                    if (! isset($seen[$n])) {
                        $seen[$n] = $d;
                        $next[] = $n;
                    }
                }
            }
            $frontier = $next;
        }

        unset($seen[$from]);
        $codes = array_map('strval', array_keys($seen));
        sort($codes);

        return $codes;
    }
}
