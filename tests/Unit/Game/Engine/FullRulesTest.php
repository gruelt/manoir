<?php

namespace Tests\Unit\Game\Engine;

use App\Game\Actor;
use App\Game\GameConfig;
use App\Game\GameState;
use App\Game\Phase;
use App\Game\Projection\Projector;

/** Règles de l'étape 5 : radio, découverte, peur, blocages, objets, cartes, furtivité, fuites. */
class FullRulesTest extends EngineTestCase
{
    private static function killerTurn(GameState $state, ?\App\Game\GameEngine $engine = null): GameState
    {
        return self::survivorsPass($engine ?? self::engine(), $state);
    }

    private static function hand(GameState $state, string ...$cards): GameState
    {
        $state->killer['hand'] = $cards;

        return $state;
    }

    // ------------------------------------------------------------------ radio et secours

    public function test_repairing_the_radio_then_holding_out_until_rescue(): void
    {
        $engine = self::engine();
        $state = self::place($engine->start(self::setup()), ['S1' => 'B5']);
        $state->repair = 4;

        $state = self::survivors($engine, $state, ['type' => 'survivor.repair', 'survivor' => 'S1'])->state;
        $this->assertSame(5, $state->repair);
        $this->assertSame(5, $state->rescue);
        $this->assertSame(['B5'], $state->noise, 'Réparer fait du bruit.');

        // Fin de la manche en cours (S1 a déjà agi).
        $state = self::play($engine, $state,
            ['survivor.pass', 'survivors', ['survivor' => 'S2']],
            ['survivor.pass', 'survivors', ['survivor' => 'S3']],
            ['survivors.end_turn', 'survivors', []],
            ['survivors.discover', 'survivors', ['survivor' => 'S2']],
            ['survivors.discover', 'survivors', ['keep' => 0]],
            ['killer.end_turn', 'killer', []],
        );
        $this->assertSame(4, $state->rescue);

        // Le compte à rebours avance à chaque début de manche des Survivants.
        for ($round = 1; $round <= 3; $round++) {
            $state = self::survivorsPass($engine, self::place($state, [], 'G6'));
            $state = self::killer($engine, $state, ['type' => 'killer.end_turn'])->state;
        }
        $this->assertSame(1, $state->rescue);

        $state = self::survivorsPass($engine, $state);
        $state = self::killer($engine, $state, ['type' => 'killer.end_turn'])->state;
        $this->assertSame('survivors', $state->winner);
        $this->assertSame('rescued', $state->winReason);
    }

    public function test_repair_rules(): void
    {
        $engine = self::engine();
        $state = $engine->start(self::setup());

        $this->assertRefused('not_radio', fn () => self::survivors($engine, $state, ['type' => 'survivor.repair', 'survivor' => 'S1']));

        $state = self::place($state, ['S1' => 'B5', 'S2' => 'B5'], killer: 'B5');
        $this->assertRefused('killer_present', fn () => self::survivors($engine, $state, ['type' => 'survivor.repair', 'survivor' => 'S1']));

        $state = self::place($state, killer: 'G6');
        $state->survivors['S1']['items'] = ['item.toolkit'];
        $state->itemCards['item.toolkit'] = ['type' => 'item', 'noisy' => false, 'effect' => 'toolkit', 'permanent' => true, 'params' => []];
        $state = self::survivors($engine, $state, ['type' => 'survivor.repair', 'survivor' => 'S1'])->state;
        $this->assertSame(2, $state->repair, 'Trousse à outils : +1.');
        $this->assertRefused('already_repaired', fn () => self::survivors($engine, $state, ['type' => 'survivor.repair', 'survivor' => 'S2']));
    }

    // ------------------------------------------------------------------ découverte

    public function test_discovery_keeps_one_card_and_an_empty_deck_loses(): void
    {
        $engine = self::engine();
        $state = $engine->start(self::setup());
        $state->discoverDeck = ['key.4', 'discover.1', 'discover.2'];

        $state = self::play($engine, $state,
            ['survivor.pass', 'survivors', ['survivor' => 'S1']],
            ['survivor.pass', 'survivors', ['survivor' => 'S2']],
            ['survivor.pass', 'survivors', ['survivor' => 'S3']],
            ['survivors.end_turn', 'survivors', []],
            ['survivors.discover', 'survivors', ['survivor' => 'S2']],
        );
        $this->assertSame(['key.4', 'discover.1'], $state->discovering['cards']);
        $this->assertNull(Projector::forKiller($state)['discovering'] ?? null);
        $this->assertRefused('invalid_choice', fn () => self::survivors($engine, $state, ['type' => 'survivors.discover', 'keep' => 5]));

        $state = self::survivors($engine, $state, ['type' => 'survivors.discover', 'keep' => 0])->state;
        $this->assertSame(1, $state->keys);
        $this->assertSame(['discover.2'], $state->discoverDeck);

        // Manche suivante avec une pioche vide : défaite des Survivants.
        $state = self::killer($engine, $state, ['type' => 'killer.end_turn'])->state;
        $state->discoverDeck = [];
        $state = self::play($engine, $state,
            ['survivor.pass', 'survivors', ['survivor' => 'S1']],
            ['survivor.pass', 'survivors', ['survivor' => 'S2']],
            ['survivor.pass', 'survivors', ['survivor' => 'S3']],
            ['survivors.end_turn', 'survivors', []],
        );
        $this->assertSame('killer', $state->winner);
        $this->assertSame('discover_deck_empty', $state->winReason);
    }

    // ------------------------------------------------------------------ peur

    public function test_dread_frightens_the_zone_and_panic_reveals(): void
    {
        $engine = self::engine();
        $state = self::place($engine->start(self::setup()), ['S1' => 'G1', 'S2' => 'G7', 'S3' => 'R2'], 'G6');
        $state->survivors['S2']['fear'] = 2;
        $state = self::hand(self::killerTurn($state, $engine), 'skill.dread', 'skill.haste');

        // Lente : pas avant d'avoir agi.
        $this->assertRefused('wrong_timing', fn () => self::killer($engine, $state, ['type' => 'killer.play_card', 'card' => 'skill.dread']));

        $state = self::killer($engine, $state, ['type' => 'killer.move', 'to' => 'G5'])->state;
        $result = self::killer($engine, $state, ['type' => 'killer.play_card', 'card' => 'skill.dread', 'discard' => ['skill.haste']]);
        $state = $result->state;

        $this->assertSame(1, $state->survivors['S1']['fear']);
        $this->assertSame(2, $state->survivors['S2']['fear'], 'Au maximum : pas de jeton de plus…');
        $this->assertSame('G7', Projector::forKiller($state)['survivors']['S2']['location'], '…mais il panique et se révèle.');
        $this->assertNull(Projector::forKiller($state)['survivors']['S1']['location']);
        $this->assertSame(0, $state->survivors['S3']['fear'], 'Zone rouge épargnée.');
        $this->assertSame([], $state->killer['hand'], 'Coût payé avec l\'autre carte.');
        $this->assertRefused('wrong_timing', fn () => self::killer($engine, self::hand($state, 'skill.dread', 'skill.haste'), ['type' => 'killer.play_card', 'card' => 'skill.dread']));
    }

    public function test_remove_fear_and_calm(): void
    {
        $engine = self::engine();
        $state = $engine->start(self::setup());
        $state->survivors['S1']['fear'] = 2;
        $state->survivors['S2']['fear'] = 1;
        $state->survivors['S3']['items'] = ['item.calm'];

        $state = self::survivors($engine, $state, ['type' => 'survivor.remove_fear', 'survivor' => 'S1'])->state;
        $state = self::survivors($engine, $state, ['type' => 'survivor.use_item', 'survivor' => 'S3', 'item' => 'item.calm', 'target' => 'S2'])->state;

        $this->assertSame(0, $state->survivors['S1']['fear']);
        $this->assertSame(0, $state->survivors['S2']['fear']);
        $this->assertSame([], $state->survivors['S3']['items']);
    }

    // ------------------------------------------------------------------ blocages et cartes

    public function test_barricade_blocks_and_survivors_can_clear_it(): void
    {
        $engine = self::engine();
        $state = self::hand(self::killerTurn(self::place($engine->start(self::setup()), [], 'G5')), 'skill.barricade', 'skill.haste');

        $this->assertRefused('not_a_door', fn () => self::killer($engine, $state, ['type' => 'killer.play_card', 'card' => 'skill.barricade', 'to' => 'G7']));
        $state = self::killer($engine, $state, ['type' => 'killer.play_card', 'card' => 'skill.barricade', 'to' => 'G6'])->state;
        $this->assertSame(['G5|G6'], $state->blocks);

        $state = self::killer($engine, $state, ['type' => 'killer.play_card', 'card' => 'skill.haste'])->state;
        $this->assertSame(3, $state->killer['actionsLeft']);

        $state = self::killer($engine, $state, ['type' => 'killer.end_turn'])->state;
        $state = self::place($state, ['S1' => 'G6']);
        $this->assertRefused('not_adjacent', fn () => self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S1', 'path' => ['G5']]));

        $result = self::survivors($engine, $state, ['type' => 'survivor.remove_block', 'survivor' => 'S1', 'to' => 'G5']);
        $this->assertSame([], $result->state->blocks);
        $this->assertNotEmpty(array_filter($result->eventsFor(Actor::KILLER), fn ($e) => $e->type === 'block.removed'), 'Le Tueur est prévenu.');
    }

    public function test_special_card_replaces_actions_and_stealth_hides_the_killer(): void
    {
        $engine = self::engine();
        $state = self::place($engine->start(self::setup()), ['S1' => 'G2'], 'G6');
        $state = self::hand(self::killerTurn($state, $engine), 'skill.shadow', 'skill.haste');

        $moved = self::killer($engine, $state, ['type' => 'killer.move', 'to' => 'G5'])->state;
        $this->assertRefused('wrong_timing', fn () => self::killer($engine, $moved, ['type' => 'killer.play_card', 'card' => 'skill.shadow', 'to' => 'G7']));

        $result = self::killer($engine, $state, ['type' => 'killer.play_card', 'card' => 'skill.shadow', 'to' => 'G2']);
        $state = $result->state;
        $this->assertTrue($state->killer['stealth']);
        $this->assertSame(0, $state->killer['actionsLeft']);
        $this->assertRefused('no_actions_left', fn () => self::killer($engine, $state, ['type' => 'killer.search']));
        $this->assertSame([], array_values(array_filter($result->eventsFor(Actor::SURVIVORS), fn ($e) => isset($e->payload['to']))));

        // Les Survivants ne savent pas où il est, et le moteur ne les empêche pas de fouiller à côté de lui.
        $state = self::killer($engine, $state, ['type' => 'killer.end_turn'])->state;
        $this->assertNull(Projector::forSurvivors($state)['killer']['location']);
        $this->assertTrue($state->killer['stealth']);

        // Réapparition au début de son prochain tour, avec une fouille gratuite : S1 est encore là.
        $state = self::survivorsPass($engine, $state);
        $this->assertFalse($state->killer['stealth']);
        $this->assertSame(Phase::EncounterAttack, $state->phase);
        $this->assertSame(['S1'], $state->encounter['remaining']);
    }

    public function test_attack_cards_raise_strength_for_the_encounter(): void
    {
        $config = new GameConfig(defenseDieFaces: [1, 1, 1, 1, 1, 1]); // 4 dés = 4
        $engine = self::engine('attaque', $config);
        $state = self::place($engine->start(self::setup()), ['S1' => 'G5'], 'G5');
        $state->killer['strength'] = 4;
        $state = self::hand(self::survivorsPass($engine, $state), 'skill.ferocity', 'skill.haste');

        $this->assertRefused('wrong_timing', fn () => self::killer($engine, $state, ['type' => 'killer.play_card', 'card' => 'skill.ferocity']));

        $state = self::play($engine, $state,
            ['killer.search', 'killer', []],
            ['killer.play_card', 'killer', ['card' => 'skill.ferocity']],
            ['encounter.attack', 'killer', []],
            ['encounter.choose_defender', 'survivors', ['survivor' => 'S1']],
            ['encounter.roll', 'survivors', []],
        );

        $this->assertSame(1, $state->survivors['S1']['health'], '4 < 4 + 2 : blessé.');
    }

    public function test_sense_ignores_the_elusive_survivor(): void
    {
        $engine = self::engine();
        $setup = self::setup();
        $setup['survivors'] = ['S1' => ['character' => 'a', 'ability' => 'unsensed'], 'S2' => 'b', 'S3' => 'c'];
        $state = self::place($engine->start($setup), ['S1' => 'G1', 'S2' => 'R1', 'S3' => 'R1']);
        $state = self::survivorsPass($engine, $state);

        $green = self::killer($engine, $state, ['type' => 'killer.sense', 'zone' => 'green']);
        $red = self::killer($engine, $state, ['type' => 'killer.sense', 'zone' => 'red']);

        $this->assertFalse($green->events[0]->payload['present']);
        $this->assertTrue($red->events[0]->payload['present']);
        $this->assertSame(1, $red->state->killer['actionsLeft']);
    }

    // ------------------------------------------------------------------ objets et capacités

    public function test_light_opens_secret_passages_and_sprint_goes_further(): void
    {
        $engine = self::engine();
        $setup = self::setup();
        $setup['survivors'] = ['S1' => 'a', 'S2' => ['character' => 'b', 'ability' => 'sprint'], 'S3' => ['character' => 'c', 'ability' => 'secret_passages']];
        $state = self::place($engine->start($setup), ['S1' => 'R4', 'S3' => 'R3']);
        $state->survivors['S1']['items'] = ['item.light'];

        $this->assertSame('G3', self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S1', 'path' => ['G3']])->state->survivors['S1']['location']);
        $this->assertSame('G4', self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S3', 'path' => ['G4']])->state->survivors['S3']['location']);
        $this->assertSame('B1', self::survivors($engine, $state, ['type' => 'survivor.move', 'survivor' => 'S2', 'path' => ['R2', 'R5', 'B1']])->state->survivors['S2']['location']);
    }

    public function test_bandage_heals_a_wounded_teammate_in_the_same_place(): void
    {
        $engine = self::engine();
        $state = $engine->start(self::setup());
        $state->survivors['S2']['health'] = 1;
        $state->survivors['S1']['items'] = ['item.bandage'];

        $this->assertRefused('not_wounded', fn () => self::survivors($engine, $state, ['type' => 'survivor.use_item', 'survivor' => 'S1', 'item' => 'item.bandage', 'target' => 'S3']));
        $state = self::survivors($engine, $state, ['type' => 'survivor.use_item', 'survivor' => 'S1', 'item' => 'item.bandage', 'target' => 'S2'])->state;

        $this->assertSame(2, $state->survivors['S2']['health']);
        $this->assertSame([], $state->survivors['S1']['items']);
    }

    public function test_trap_and_defence_item_add_to_the_roll(): void
    {
        $config = new GameConfig(defenseDieFaces: [0, 0, 0, 0, 0, 0]);
        $engine = self::engine('piege', $config);
        $state = self::place($engine->start(self::setup()), ['S1' => 'G5'], 'G5');
        $state->killer['strength'] = 4;
        $state->trap = 'G5';
        $state->survivors['S1']['items'] = ['item.club'];
        $state = self::survivorsPass($engine, $state);

        $result = $engine->handle(
            self::play($engine, $state, ['killer.search', 'killer', []], ['encounter.attack', 'killer', []], ['encounter.choose_defender', 'survivors', ['survivor' => 'S1']]),
            ['type' => 'encounter.roll', 'item' => 'item.club'],
            Actor::survivors(),
        );

        $roll = array_values(array_filter($result->events, fn ($e) => $e->type === 'encounter.dice_rolled'))[0];
        $this->assertSame(4, $roll->payload['total'], '0 aux dés + 2 (gourdin) + 2 (piège).');
        $this->assertTrue($roll->payload['repelled']);
        $this->assertNull($result->state->trap, 'Le piège est consommé.');
        $this->assertFalse(in_array('item.club', $result->state->survivors['S1']['items'], true), 'Gourdin défaussé après usage.');
    }

    public function test_firecracker_in_the_killers_room_covers_real_noise(): void
    {
        $engine = self::engine();
        $state = self::place($engine->start(self::setup()), ['S1' => 'G7', 'S2' => 'R3'], 'G5');
        $state->survivors['S1']['items'] = ['item.firecracker'];
        $state->searchDeck = ['item.3']; // bruyant

        $state = self::play($engine, $state,
            ['survivor.use_item', 'survivors', ['survivor' => 'S1', 'item' => 'item.firecracker', 'to' => 'G5']],
            ['survivor.search', 'survivors', ['survivor' => 'S2']],
            ['survivor.pass', 'survivors', ['survivor' => 'S3']],
            ['survivors.end_turn', 'survivors', []],
            ['survivors.discover', 'survivors', ['survivor' => 'S3']],
            ['survivors.discover', 'survivors', ['keep' => 0]],
        );

        $this->assertSame(['G5'], Projector::forKiller($state)['noise'], 'Le bruit du fumoir est couvert.');
    }

    public function test_escape_through_the_hidden_exit_with_the_secret_map(): void
    {
        $engine = self::engine();
        $state = self::place($engine->start(self::setup()), ['S1' => 'G6', 'S2' => 'G6', 'S3' => 'G6'], 'R1');
        $state->secretMap = true;
        $state = self::survivorsPass($engine, $state);

        $state = self::killer($engine, $state, ['type' => 'killer.end_turn'])->state;

        $this->assertSame('survivors', $state->winner);
        $this->assertSame('escaped_hidden_exit', $state->winReason);
    }

    public function test_state_from_step_four_still_loads(): void
    {
        $old = self::engine()->start(self::setup())->toArray();
        unset($old['discoverDeck'], $old['trap'], $old['firecrackers']);
        $old['unknownLegacyKey'] = true;

        $state = GameState::fromArray($old);

        $this->assertSame([], $state->discoverDeck);
        $this->assertNull($state->trap);
    }

    // ------------------------------------------------------------------ étape 6 : nouveaux effets

    private static function withCards(GameState $state, array $cards): GameState
    {
        foreach ($cards as $code => $card) {
            $state->killerCards[$code] = ['name' => $code, 'params' => [], ...$card];
        }
        $state->killer['hand'] = array_keys($cards);

        return $state;
    }

    public function test_stalk_counts_survivors_in_a_zone_except_the_elusive_one(): void
    {
        $engine = self::engine();
        $setup = self::setup();
        $setup['survivors'] = ['S1' => ['character' => 'a', 'ability' => 'unsensed'], 'S2' => 'b', 'S3' => 'c'];
        $state = self::place($engine->start($setup), ['S1' => 'G1', 'S2' => 'G2', 'S3' => 'G7']);
        $state = self::withCards(self::survivorsPass($engine, $state), [
            'stalk' => ['effect' => 'stalk', 'speed' => 'fast', 'cost' => 0],
        ]);

        $result = self::killer($engine, $state, ['type' => 'killer.play_card', 'card' => 'stalk', 'zone' => 'green']);
        $event = array_values(array_filter($result->events, fn ($e) => $e->type === 'killer.stalked'))[0];

        $this->assertSame(2, $event->payload['count']);
    }

    public function test_howl_frightens_survivors_within_range(): void
    {
        $engine = self::engine();
        $state = self::place($engine->start(self::setup()), ['S1' => 'G7', 'S2' => 'G2', 'S3' => 'R1'], 'G6');
        $state = self::withCards(self::survivorsPass($engine, $state), [
            'howl' => ['effect' => 'howl', 'speed' => 'slow', 'cost' => 0, 'params' => ['range' => 2]],
        ]);

        $state = self::killer($engine, $state, ['type' => 'killer.move', 'to' => 'G5'])->state;
        $state = self::killer($engine, $state, ['type' => 'killer.play_card', 'card' => 'howl'])->state;

        $this->assertSame(1, $state->survivors['S1']['fear'], 'G7 : 1 pas.');
        $this->assertSame(1, $state->survivors['S2']['fear'], 'G2 : 2 pas.');
        $this->assertSame(0, $state->survivors['S3']['fear'], 'R1 : trop loin.');
    }

    public function test_lockdown_blocks_several_doors(): void
    {
        $engine = self::engine();
        $state = self::withCards(self::survivorsPass($engine, self::place($engine->start(self::setup()), [], 'G5')), [
            'lock' => ['effect' => 'lockdown', 'speed' => 'fast', 'cost' => 0, 'params' => ['doors' => 2]],
        ]);

        $state = self::killer($engine, $state, ['type' => 'killer.play_card', 'card' => 'lock'])->state;

        $this->assertSame(['G4|G5', 'G5|G6'], $state->blocks);
    }

    public function test_locked_cards_join_the_deck_at_the_next_level(): void
    {
        $engine = self::engine();
        $setup = self::setup();
        $setup['killer']['locked'] = [2 => ['skill.rage', 'skill.rage']];
        $state = self::survivorsPass($engine, $engine->start($setup));
        $state->killer['deck'] = [];
        $state->killer['discard'] = ['skill.haste'];
        $state->killer['hand'] = [];

        $state = self::killer($engine, $state, ['type' => 'killer.end_turn'])->state;

        $this->assertSame(2, $state->killer['level']);
        $all = [...$state->killer['hand'], ...$state->killer['deck']];
        sort($all);
        $this->assertSame(['skill.haste', 'skill.rage', 'skill.rage'], $all);
        $this->assertArrayNotHasKey(2, $state->killer['locked']);
    }
}
