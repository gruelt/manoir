<?php

namespace Tests\Unit\Game;

use App\Game\Abilities;
use App\Game\Actor;
use App\Game\Effects\KillerEffect;
use App\Game\GameEngine;
use App\Game\ItemEffect;
use App\Game\Projection\Projector;
use Tests\Unit\Game\Engine\EngineTestCase;

/**
 * Le contenu original (database/data/content.php) est cohérent avec le moteur,
 * et chaque Tueur joue des parties complètes sans blocage ni fuite.
 */
class ContentTest extends EngineTestCase
{
    /** @return array<string, mixed> */
    private static function content(): array
    {
        return require __DIR__.'/../../../database/data/content.php';
    }

    /** @param list<array<string, mixed>> $list */
    private static function find(array $list, string $code): array
    {
        return array_values(array_filter($list, fn ($x) => $x['code'] === $code))[0];
    }

    /**
     * Mise en place équivalente à GameSetupBuilder, sans base de données.
     *
     * @return array<string, mixed>
     */
    private static function setupFor(string $killerCode, array $survivorCodes = ['odile', 'capucine', 'hugo']): array
    {
        $c = self::content();
        $killer = self::find($c['killers'], $killerCode);
        $deck = $locked = $cards = [];

        foreach ($killer['cards'] as [$code, $name, , $effect, $speed, $cost, $params, $copies, $level]) {
            $cards[$code] = ['name' => $name, 'effect' => $effect, 'speed' => $speed, 'cost' => $cost, 'params' => $params];
            $copiesList = array_fill(0, $copies, $code);
            if (($level ?? 1) > 1) {
                $locked[$level] = [...($locked[$level] ?? []), ...$copiesList];
            } else {
                array_push($deck, ...$copiesList);
            }
        }

        $deckOf = function (string $name) use ($c) {
            $out = [];
            foreach ($c['items'][$name] as [$code, $label, , $effect, $noisy, $permanent, $params, $copies]) {
                for ($i = 0; $i < $copies; $i++) {
                    $out[] = ['code' => $code, 'name' => $label, 'effect' => $effect, 'noisy' => $noisy, 'permanent' => $permanent, 'params' => $params];
                }
            }

            return $out;
        };

        $survivors = $starting = [];
        foreach (['S1', 'S2', 'S3'] as $i => $slot) {
            $s = self::find($c['survivors'], $survivorCodes[$i]);
            $survivors[$slot] = ['character' => $s['code'], 'ability' => $s['ability_code']];
            $starting[$slot] = array_values(array_filter($deckOf('start'), fn ($item) => in_array($item['code'], $s['starting_items'], true)));
        }

        return [
            'survivors' => $survivors,
            'starting_items' => $starting,
            'killer' => ['strength' => $killer['base_strength'], 'deck' => $deck, 'cards' => $cards, 'locked' => $locked],
            'search_deck' => $deckOf('search'),
            'discover_deck' => $deckOf('discover'),
        ];
    }

    public function test_content_uses_only_known_effects_and_unique_codes(): void
    {
        $c = self::content();
        $codes = [];
        $abilities = (new \ReflectionClass(Abilities::class))->getConstants();
        $itemEffects = (new \ReflectionClass(ItemEffect::class))->getConstants();

        $this->assertCount(3, $c['killers']);
        $this->assertCount(5, $c['survivors']);

        foreach ($c['killers'] as $k) {
            $this->assertGreaterThan(9, array_sum(array_column($k['cards'], 7)), "{$k['code']} : deck trop petit.");
            foreach ($k['cards'] as $card) {
                $this->assertContains($card[3], KillerEffect::ALL, "Effet inconnu : {$card[0]}");
                $this->assertContains($card[4], ['fast', 'slow', 'special', 'attack'], "Vitesse inconnue : {$card[0]}");
                $codes[] = $card[0];
            }
        }

        foreach ($c['items'] as $deck => $items) {
            foreach ($items as $item) {
                if ($item[3] !== null) {
                    $this->assertContains($item[3], $itemEffects, "Effet d'objet inconnu : {$item[0]}");
                }
                $codes[] = $item[0];
            }
        }

        foreach ($c['survivors'] as $s) {
            $this->assertContains($s['ability_code'], $abilities, "Capacité inconnue : {$s['code']}");
            foreach ($s['starting_items'] as $code) {
                $this->assertContains($code, array_column($c['items']['start'], 0), "Objet de départ absent : {$code}");
            }
        }

        $this->assertSame(count($codes), count(array_unique($codes)), 'Codes de cartes en double.');
        $this->assertSame(5, count(array_unique(array_column($c['survivors'], 'ability_code'))), 'Une capacité par Survivant.');
    }

    public function test_exactly_five_keys_and_one_secret_map(): void
    {
        $count = fn (string $effect) => array_sum(array_map(
            fn ($item) => $item[3] === $effect ? $item[7] : 0,
            [...self::content()['items']['search'], ...self::content()['items']['discover']],
        ));

        $this->assertSame(5, $count(ItemEffect::KEY));
        $this->assertSame(1, $count(ItemEffect::SECRET_MAP));
        $this->assertSame(20, array_sum(array_column(self::content()['items']['discover'], 7)), 'Environ 10 manches de découverte.');
    }

    public function test_setup_applies_abilities_starting_items_and_locked_cards(): void
    {
        $state = self::engine()->start(self::setupFor('veilleur'));

        $this->assertSame('deep_pockets', $state->survivors['S1']['ability']);
        $this->assertSame(['start.trousseau-de-sels'], $state->survivors['S1']['items']);
        $this->assertSame(6, $state->killer['strength']);
        $this->assertSame(['veilleur.tour-de-cles', 'veilleur.rage-froide'], $state->killer['locked'][2]);
        $this->assertFalse(in_array('veilleur.rage-froide', [...$state->killer['deck'], ...$state->killer['hand']], true));
    }

    public function test_every_killer_plays_full_games_without_leaks_or_deadlocks(): void
    {
        $content = self::content();
        $survivorSets = [['odile', 'capucine', 'hugo'], ['bastien', 'ines', 'capucine'], ['hugo', 'ines', 'odile']];
        $stats = [];

        foreach ($content['killers'] as $k) {
            for ($g = 0; $g < 120; $g++) {
                mt_srand(crc32("{$k['code']}-{$g}"));
                $engine = self::engine("contenu-{$k['code']}-{$g}");
                $state = $engine->start(self::setupFor($k['code'], $survivorSets[$g % 3]));
                $played = [];

                for ($n = 0; $n < 800 && ! $state->isOver(); $n++) {
                    $actor = $state->phase->side() === Actor::KILLER ? Actor::killer() : Actor::survivors();
                    $options = $engine->availableActions($state, $actor);
                    $this->assertNotEmpty($options, "Blocage en {$state->phase->value}");

                    $pick = $options[mt_rand(0, count($options) - 1)];
                    $input = array_intersect_key($pick, array_flip(['type', 'survivor', 'item', 'card']));
                    foreach (['destinations' => 'to', 'targets' => 'target', 'zones' => 'zone', 'choices' => 'keep'] as $from => $to) {
                        if (! empty($pick[$from])) {
                            $input[$to] = $pick[$from][mt_rand(0, count($pick[$from]) - 1)];
                        }
                    }
                    if (isset($pick['choices'])) {
                        unset($input['survivor']);
                    }
                    if (! empty($pick['destinations']) || ! isset($pick['destinations'])) {
                        $result = $engine->handle($state, $input, $actor);
                        $state = $result->state;
                        if (($input['type'] ?? '') === 'killer.play_card') {
                            $played[$state->killerCards[$input['card']]['effect']] = true;
                        }

                        foreach (Projector::forKiller($state)['survivors'] as $id => $view) {
                            if ($view['location'] !== null) {
                                $this->assertSame($state->survivors[$id]['location'], $view['location']);
                            }
                        }
                    }
                }

                $stats[$k['code']][$state->winner ?? 'running'] = ($stats[$k['code']][$state->winner ?? 'running'] ?? 0) + 1;
                $stats[$k['code']]['effects'] = array_unique([...($stats[$k['code']]['effects'] ?? []), ...array_keys($played)]);
                $stats[$k['code']]['levels'][] = $state->killer['level'];
            }

            // Chaque type de carte du Tueur a été joué au moins une fois.
            $expected = array_unique(array_column($k['cards'], 3));
            sort($expected);
            $seen = $stats[$k['code']]['effects'];
            sort($seen);
            $this->assertSame($expected, $seen, "{$k['code']} : effets jamais joués.");
        }

        // Pour information quand on lance le test seul.
        if (getenv('CONTENT_STATS')) {
            fwrite(STDERR, json_encode(array_map(fn ($s) => [...$s, 'levels' => max($s['levels'])], $stats), JSON_PRETTY_PRINT)."\n");
        }
    }
}
