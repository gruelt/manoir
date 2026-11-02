<?php

namespace Tests\Unit\Game\Engine;

use App\Game\Actor;
use App\Game\Board\Board;
use App\Game\GameConfig;
use App\Game\GameEngine;
use App\Game\GameState;
use App\Game\Result;
use PHPUnit\Framework\TestCase;

/**
 * Base des tests du moteur : manoir des Hautes-Brumes, 3 Survivants,
 * un Tueur de force 5 et des decks génériques. Aucune base de données.
 */
abstract class EngineTestCase extends TestCase
{
    protected static function board(): Board
    {
        $data = require __DIR__.'/../../../../database/data/maps/hautes-brumes.php';
        $locations = [];
        foreach ($data['locations'] as $l) {
            $locations[$l['code']] = ['zone' => $l['zone'], 'item' => $l['is_item_location'], 'radio' => $l['is_radio'], 'exit' => $l['exit_type'], 'name' => $l['name']];
        }

        return new Board($locations, $data['links']);
    }

    protected static function engine(string $seed = 'test', ?GameConfig $config = null): GameEngine
    {
        return new GameEngine(self::board(), $seed, $config ?? new GameConfig);
    }

    /** @return array<string, mixed> */
    protected static function setup(): array
    {
        $search = [];
        for ($i = 1; $i <= 3; $i++) {
            $search[] = ['code' => "key.{$i}", 'effect' => 'key'];
        }
        for ($i = 1; $i <= 10; $i++) {
            $search[] = ['code' => "item.{$i}", 'noisy' => $i % 3 === 0];
        }
        $search[] = ['code' => 'item.light', 'effect' => 'light', 'permanent' => true];
        $search[] = ['code' => 'item.bandage', 'effect' => 'bandage'];
        $search[] = ['code' => 'item.trap', 'effect' => 'trap'];
        $search[] = ['code' => 'item.firecracker', 'effect' => 'firecracker', 'noisy' => true];
        $search[] = ['code' => 'item.club', 'effect' => 'defense', 'params' => ['bonus' => 2]];

        $discover = [
            ['code' => 'key.4', 'effect' => 'key'],
            ['code' => 'key.5', 'effect' => 'key'],
            ['code' => 'item.map', 'effect' => 'secret_map'],
            ['code' => 'item.toolkit', 'effect' => 'toolkit', 'permanent' => true],
            ['code' => 'item.calm', 'effect' => 'calm'],
        ];
        for ($i = 1; $i <= 15; $i++) {
            $discover[] = ['code' => "discover.{$i}"];
        }

        $killerDeck = [];
        $cards = [
            'skill.haste' => ['effect' => 'haste', 'speed' => 'fast', 'cost' => 0],
            'skill.dread' => ['effect' => 'dread', 'speed' => 'slow', 'cost' => 1],
            'skill.barricade' => ['effect' => 'barricade', 'speed' => 'fast', 'cost' => 0],
            'skill.ferocity' => ['effect' => 'ferocity', 'speed' => 'attack', 'cost' => 1, 'params' => ['strength' => 2]],
            'skill.shadow' => ['effect' => 'shadow', 'speed' => 'special', 'cost' => 1, 'params' => ['steps' => 3]],
        ];
        foreach (array_keys($cards) as $code) {
            array_push($killerDeck, $code, $code);
        }

        return [
            'survivors' => ['S1' => 'marin', 'S2' => 'medecin', 'S3' => 'etudiante'],
            'killer' => ['strength' => 5, 'deck' => $killerDeck, 'cards' => $cards],
            'search_deck' => $search,
            'discover_deck' => $discover,
        ];
    }

    /** Applique une suite de commandes ; [type, side, extra] */
    protected static function play(GameEngine $engine, GameState $state, array ...$commands): GameState
    {
        foreach ($commands as [$type, $side, $extra]) {
            $actor = $side === Actor::KILLER ? Actor::killer() : Actor::survivors();
            $state = $engine->handle($state, ['type' => $type, ...$extra], $actor)->state;
        }

        return $state;
    }

    /** Les 3 Survivants passent, finissent leur tour et S1 découvre (garde la 1re carte). */
    protected static function survivorsPass(GameEngine $engine, GameState $state): GameState
    {
        return self::play($engine, $state,
            ['survivor.pass', 'survivors', ['survivor' => 'S1']],
            ['survivor.pass', 'survivors', ['survivor' => 'S2']],
            ['survivor.pass', 'survivors', ['survivor' => 'S3']],
            ['survivors.end_turn', 'survivors', []],
            ['survivors.discover', 'survivors', ['survivor' => 'S1']],
            ['survivors.discover', 'survivors', ['keep' => 0]],
        );
    }

    protected static function survivors(GameEngine $engine, GameState $state, array $input): Result
    {
        return $engine->handle($state, $input, Actor::survivors());
    }

    protected static function killer(GameEngine $engine, GameState $state, array $input): Result
    {
        return $engine->handle($state, $input, Actor::killer());
    }

    /** Place directement des pions (mise en situation des tests). */
    protected static function place(GameState $state, array $survivors = [], ?string $killer = null): GameState
    {
        $state = clone $state;
        foreach ($survivors as $id => $location) {
            $state->survivors[$id]['location'] = $location;
        }
        if ($killer !== null) {
            $state->killer['location'] = $killer;
        }

        return $state;
    }

    protected function assertRefused(string $reason, callable $fn): void
    {
        try {
            $fn();
        } catch (\App\Game\IllegalAction $e) {
            $this->assertSame($reason, $e->reason, $e->getMessage());

            return;
        }

        $this->fail("Action acceptée alors qu'elle devait être refusée ({$reason}).");
    }
}
