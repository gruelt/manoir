<?php

namespace Tests\Unit\Game\Engine;

use App\Game\Phase;

class SetupAndSurvivorsTest extends EngineTestCase
{
    public function test_setup_places_pieces_and_deals_cards(): void
    {
        $state = self::engine()->start(self::setup());

        $this->assertSame(Phase::SurvivorsActions, $state->phase);
        $this->assertSame(['R1', 'R1', 'R1'], array_column($state->survivors, 'location'));
        $this->assertSame('G6', $state->killer['location']);
        $this->assertCount(2, $state->killer['hand']);
        $this->assertCount(8, $state->killer['deck']);
        $this->assertCount(20, $state->discoverDeck);
        $this->assertCount(18, $state->searchDeck);
    }

    public function test_setup_is_deterministic_for_a_seed(): void
    {
        $a = self::engine('graine-1')->start(self::setup());
        $b = self::engine('graine-1')->start(self::setup());
        $c = self::engine('graine-2')->start(self::setup());

        $this->assertSame($a->toArray(), $b->toArray());
        $this->assertNotSame($a->searchDeck, $c->searchDeck);
    }

    public function test_survivor_moves_up_to_two_steps(): void
    {
        $engine = self::engine();
        $state = $engine->start(self::setup());

        $result = self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S1', 'path' => ['R2', 'R3']]);

        $this->assertSame('R3', $result->state->survivors['S1']['location']);
        $this->assertTrue($result->state->survivors['S1']['acted']);
        $this->assertSame('R1', $state->survivors['S1']['location'], "L'état d'entrée ne doit pas changer.");
    }

    public function test_move_with_destination_only_uses_shortest_path(): void
    {
        $engine = self::engine();
        $state = $engine->start(self::setup());

        $result = self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S2', 'to' => 'R5']);

        $this->assertSame('R5', $result->state->survivors['S2']['location']);
    }

    public function test_invalid_moves_are_refused(): void
    {
        $engine = self::engine();
        $state = $engine->start(self::setup());

        $this->assertRefused('invalid_path', fn () => self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S1', 'path' => ['R2', 'R3', 'R4']]));
        $this->assertRefused('not_adjacent', fn () => self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S1', 'path' => ['R3']]));
        $this->assertRefused('invalid_path', fn () => self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S1', 'to' => 'G6']));

        // Passage secret sans objet adapté : refusé.
        $state = self::place($state, ['S1' => 'R4']);
        $this->assertRefused('not_adjacent', fn () => self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S1', 'path' => ['G3']]));
    }

    public function test_blocked_doors_stop_survivors(): void
    {
        $engine = self::engine();
        $state = $engine->start(self::setup());
        $state->blocks = ['R1|R2'];

        $this->assertRefused('not_adjacent', fn () => self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S1', 'path' => ['R2']]));
        // Le détour par la chapelle reste possible.
        $result = self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S1', 'path' => ['R6', 'R5']]);
        $this->assertSame('R5', $result->state->survivors['S1']['location']);
    }

    public function test_one_action_per_survivor_per_round(): void
    {
        $engine = self::engine();
        $state = $engine->start(self::setup());
        $state = self::survivors($engine, $state, ['type' => 'survivor.pass', 'survivor' => 'S1'])->state;

        $this->assertRefused('already_acted', fn () => self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S1', 'path' => ['R2']]));
        $this->assertRefused('survivors_must_act', fn () => self::survivors($engine, $state, ['type' => 'survivors.end_turn']));
    }

    public function test_side_and_phase_are_enforced(): void
    {
        $engine = self::engine();
        $state = $engine->start(self::setup());

        $this->assertRefused('wrong_side', fn () => self::killer($engine, $state, ['type' => 'survivor.pass', 'survivor' => 'S1']));
        $this->assertRefused('wrong_phase', fn () => self::killer($engine, $state, ['type' => 'killer.search']));
        $this->assertRefused('unknown_command', fn () => self::survivors($engine, $state, ['type' => 'survivor.fly']));
        $this->assertRefused('not_your_survivor', fn () => $engine->handle($state, ['type' => 'survivor.pass', 'survivor' => 'S2'], \App\Game\Actor::survivors(['S1'])));
    }

    public function test_search_rules(): void
    {
        $engine = self::engine();
        $state = $engine->start(self::setup());

        $this->assertRefused('not_item_location', fn () => self::survivors($engine, $state, ['type' => 'survivor.search', 'survivor' => 'S1']));

        $state = self::place($state, ['S1' => 'G5'], killer: 'G5');
        $this->assertRefused('killer_present', fn () => self::survivors($engine, $state, ['type' => 'survivor.search', 'survivor' => 'S1']));

        $state = self::place($state, killer: 'G6');
        $state->searchDeck = [
            'key.1',
            'item.3',
        ];
        $state = self::place($state, ['S2' => 'G5']);

        $state = self::survivors($engine, $state, ['type' => 'survivor.search', 'survivor' => 'S1'])->state;
        $this->assertSame(1, $state->keys);
        $this->assertSame([], $state->survivors['S1']['items'], 'Les clés ne prennent pas de place.');
        $this->assertSame([], $state->noise);

        $state = self::survivors($engine, $state, ['type' => 'survivor.search', 'survivor' => 'S2'])->state;
        $this->assertSame(['item.3'], $state->survivors['S2']['items']);
        $this->assertSame(['G5'], $state->noise);
    }

    public function test_full_inventory_discards_the_new_item(): void
    {
        $engine = self::engine();
        $state = self::place($engine->start(self::setup()), ['S1' => 'R3']);
        $state->survivors['S1']['items'] = ['a', 'b', 'c'];
        $state->searchDeck = ['item.6']; // objet bruyant

        $result = self::survivors($engine, $state, ['type' => 'survivor.search', 'survivor' => 'S1']);

        $this->assertSame(['a', 'b', 'c'], $result->state->survivors['S1']['items']);
        $this->assertSame(['R3'], $result->state->noise, 'Un objet bruyant fait du bruit même défaussé.');
    }

    public function test_end_of_survivor_turn_announces_noise_and_hands_over(): void
    {
        $engine = self::engine();
        $state = $engine->start(self::setup());
        $state->noise = ['R3'];

        $state = self::play($engine, $state,
            ['survivor.pass', 'survivors', ['survivor' => 'S1']],
            ['survivor.pass', 'survivors', ['survivor' => 'S2']],
            ['survivor.pass', 'survivors', ['survivor' => 'S3']],
        );
        $state = self::survivors($engine, $state, ['type' => 'survivors.end_turn'])->state;
        $this->assertSame(Phase::SurvivorsDiscover, $state->phase);
        $state = self::survivors($engine, $state, ['type' => 'survivors.discover', 'survivor' => 'S2'])->state;
        $result = self::survivors($engine, $state, ['type' => 'survivors.discover', 'keep' => 1]);

        $this->assertSame(Phase::KillerActions, $result->state->phase);
        $this->assertSame(2, $result->state->killer['actionsLeft']);
        $announce = array_values(array_filter($result->eventsFor('killer'), fn ($e) => $e->type === 'noise.announced'));
        $this->assertSame(['R3'], $announce[0]->payload['locations']);
    }
}
