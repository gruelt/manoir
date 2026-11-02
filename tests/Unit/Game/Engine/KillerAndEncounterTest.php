<?php

namespace Tests\Unit\Game\Engine;

use App\Game\GameConfig;
use App\Game\Phase;

class KillerAndEncounterTest extends EngineTestCase
{
    /** Tueur à son tour, en $killerAt, Survivants placés. */
    private static function killerTurn(array $survivors, string $killerAt, ?GameConfig $config = null): array
    {
        $engine = self::engine('rencontre', $config);
        $state = self::place($engine->start(self::setup()), $survivors, $killerAt);
        $state = self::survivorsPass($engine, $state);

        return [$engine, $state];
    }

    public function test_killer_moves_one_step_and_has_two_actions(): void
    {
        [$engine, $state] = self::killerTurn([], 'G6');

        $this->assertRefused('not_adjacent', fn () => self::killer($engine, $state, ['type' => 'killer.move', 'to' => 'G4']));

        $state = self::killer($engine, $state, ['type' => 'killer.move', 'to' => 'G5'])->state;
        $state = self::killer($engine, $state, ['type' => 'killer.move', 'to' => 'G7'])->state;
        $this->assertSame('G7', $state->killer['location']);
        $this->assertRefused('no_actions_left', fn () => self::killer($engine, $state, ['type' => 'killer.move', 'to' => 'G2']));
    }

    public function test_killer_breaks_through_blocked_doors(): void
    {
        [$engine, $state] = self::killerTurn([], 'G6');
        $state->blocks = ['G5|G6'];

        $result = self::killer($engine, $state, ['type' => 'killer.move', 'to' => 'G5']);

        $this->assertSame([], $result->state->blocks);
    }

    public function test_empty_search_reveals_nothing(): void
    {
        [$engine, $state] = self::killerTurn([], 'G6');

        $result = self::killer($engine, $state, ['type' => 'killer.search']);

        $this->assertSame(Phase::KillerActions, $result->state->phase);
        $this->assertSame([], $result->state->revealed);
    }

    public function test_search_finds_survivors_and_starts_an_encounter(): void
    {
        [$engine, $state] = self::killerTurn(['S1' => 'G5', 'S2' => 'G5'], 'G5');

        $result = self::killer($engine, $state, ['type' => 'killer.search']);

        $this->assertSame(Phase::EncounterAttack, $result->state->phase);
        $this->assertSame(['S1' => 'G5', 'S2' => 'G5'], $result->state->revealed);
        $this->assertSame(['S1', 'S2'], $result->state->encounter['remaining']);
    }

    public function test_a_strong_defence_repels_the_killer(): void
    {
        $config = new GameConfig(defenseDieFaces: [3, 3, 3, 3, 3, 3]);
        [$engine, $state] = self::killerTurn(['S1' => 'G5'], 'G5', $config);
        $handBefore = count($state->killer['hand']);

        $state = self::play($engine, $state,
            ['killer.search', 'killer', []],
            ['encounter.attack', 'killer', []],
            ['encounter.choose_defender', 'survivors', ['survivor' => 'S1']],
            ['encounter.roll', 'survivors', []],
        );

        $this->assertSame(2, $state->survivors['S1']['health']);
        $this->assertSame(max(0, $handBefore - 2), count($state->killer['hand']));
        $this->assertSame(Phase::EncounterEscape, $state->phase);
    }

    public function test_a_weak_defence_wounds_then_the_killer_attacks_the_next_survivor(): void
    {
        $config = new GameConfig(defenseDieFaces: [0, 0, 0, 0, 0, 0]);
        [$engine, $state] = self::killerTurn(['S1' => 'G5', 'S2' => 'G5'], 'G5', $config);

        $state = self::play($engine, $state,
            ['killer.search', 'killer', []],
            ['encounter.attack', 'killer', []],
            ['encounter.choose_defender', 'survivors', ['survivor' => 'S2']],
            ['encounter.roll', 'survivors', []],
        );

        $this->assertSame(1, $state->survivors['S2']['health']);
        $this->assertSame(Phase::EncounterAttack, $state->phase);
        $this->assertSame(['S1'], $state->encounter['remaining']);
        $state = self::killer($engine, $state, ['type' => 'encounter.attack'])->state;
        $this->assertRefused('not_in_encounter', fn () => self::survivors($engine, $state, ['type' => 'encounter.choose_defender', 'survivor' => 'S2']));
    }

    public function test_fear_removes_defence_dice(): void
    {
        $config = new GameConfig(defenseDieFaces: [3, 3, 3, 3, 3, 3]);
        [$engine, $state] = self::killerTurn(['S1' => 'G5'], 'G5', $config);
        $state->survivors['S1']['fear'] = 2; // 4 - 2 = 2 dés → 6 >= 5 avec des 3… on vise l'échec :
        $state->killer['strength'] = 7;

        $state = self::play($engine, $state,
            ['killer.search', 'killer', []],
            ['encounter.attack', 'killer', []],
            ['encounter.choose_defender', 'survivors', ['survivor' => 'S1']],
            ['encounter.roll', 'survivors', []],
        );

        $this->assertSame(1, $state->survivors['S1']['health']);
    }

    public function test_an_eliminated_survivor_ends_the_game(): void
    {
        $config = new GameConfig(defenseDieFaces: [0, 0, 0, 0, 0, 0]);
        [$engine, $state] = self::killerTurn(['S1' => 'G5'], 'G5', $config);
        $state->survivors['S1']['health'] = 1;

        $result = $engine->handle(
            self::play($engine, $state, ['killer.search', 'killer', []], ['encounter.attack', 'killer', []], ['encounter.choose_defender', 'survivors', ['survivor' => 'S1']]),
            ['type' => 'encounter.roll'],
            \App\Game\Actor::survivors(),
        );

        $this->assertSame(Phase::Finished, $result->state->phase);
        $this->assertSame('killer', $result->state->winner);
        $this->assertRefused('game_over', fn () => self::survivors($engine, $result->state, ['type' => 'survivor.pass', 'survivor' => 'S2']));
    }

    public function test_escape_hides_the_survivor_and_starts_a_new_round(): void
    {
        $config = new GameConfig(defenseDieFaces: [3, 3, 3, 3, 3, 3]);
        [$engine, $state] = self::killerTurn(['S1' => 'G5', 'S2' => 'G5'], 'G5', $config);

        $state = self::play($engine, $state,
            ['killer.search', 'killer', []],
            ['encounter.attack', 'killer', []],
            ['encounter.choose_defender', 'survivors', ['survivor' => 'S1']],
            ['encounter.roll', 'survivors', []],
        );
        $this->assertSame(['S1', 'S2'], $state->encounter['escaping']);

        $this->assertRefused('not_adjacent', fn () => self::survivors($engine, $state, ['type' => 'encounter.escape', 'survivor' => 'S1', 'to' => 'R1']));

        $state = self::survivors($engine, $state, ['type' => 'encounter.escape', 'survivor' => 'S1', 'to' => 'G7'])->state;
        $this->assertArrayNotHasKey('S1', $state->revealed);

        $round = $state->round;
        $state = self::survivors($engine, $state, ['type' => 'encounter.escape', 'survivor' => 'S2'])->state; // reste sur place

        $this->assertSame(Phase::SurvivorsActions, $state->phase);
        $this->assertSame($round + 1, $state->round);
        $this->assertSame('G7', $state->survivors['S1']['location']);
        $this->assertSame([], $state->revealed);
        $this->assertSame([], $state->noise);
    }

    public function test_empty_killer_deck_reshuffles_and_levels_up(): void
    {
        [$engine, $state] = self::killerTurn([], 'G6');
        $state->killer['deck'] = ['skill.a'];
        $state->killer['discard'] = ['skill.b', 'skill.c', 'skill.d'];
        $state->killer['hand'] = [];

        $state = self::killer($engine, $state, ['type' => 'killer.end_turn'])->state;

        $this->assertSame(2, $state->killer['level']);
        $this->assertSame(6, $state->killer['strength']);
        $this->assertCount(3, $state->killer['hand']);
        $this->assertSame([], $state->killer['discard']);
    }

    public function test_survivors_win_with_all_keys_at_the_main_exit(): void
    {
        [$engine, $state] = self::killerTurn([], 'G6');
        $state->keys = 5;

        $state = self::killer($engine, $state, ['type' => 'killer.end_turn'])->state;

        $this->assertSame(Phase::Finished, $state->phase);
        $this->assertSame('survivors', $state->winner);
        $this->assertSame('escaped_main_exit', $state->winReason);
    }
}
