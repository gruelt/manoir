<?php

namespace Tests\Unit\Game\Engine;

use App\Game\Actor;
use App\Game\GameEngine;
use App\Game\GameEvent;
use App\Game\GameState;
use App\Game\Phase;
use App\Game\Projection\Projector;

/**
 * Parties complètes jouées au hasard parmi les actions légales.
 * Vérifie la non-fuite d'information, le rejeu et l'absence de blocage.
 */
class SimulationTest extends EngineTestCase
{
    /** Nombre de parties simulées pour la non-fuite (variable LEAK_GAMES en CI). */
    private static function games(): int
    {
        return (int) (getenv('LEAK_GAMES') ?: 1000);
    }

    private const MAX_COMMANDS = 600;

    /**
     * Joue une partie aléatoire. $observe est appelé après chaque commande.
     *
     * @return array{state: GameState, commands: list<array{0: array<string, mixed>, 1: string}>}
     */
    private static function randomGame(GameEngine $engine, int $pickerSeed, ?callable $observe = null): array
    {
        mt_srand($pickerSeed);
        $state = $engine->start(self::setup());
        $commands = [];

        for ($n = 0; $n < self::MAX_COMMANDS && ! $state->isOver(); $n++) {
            $side = $state->phase->side();
            $actor = $side === Actor::KILLER ? Actor::killer() : Actor::survivors();
            $options = $engine->availableActions($state, $actor);

            if ($options === []) {
                throw new \RuntimeException("Partie bloquée en phase {$state->phase->value}.");
            }

            $pick = $options[mt_rand(0, count($options) - 1)];
            $input = ['type' => $pick['type']];
            $any = fn (array $list) => $list[mt_rand(0, count($list) - 1)];
            foreach (['survivor', 'item', 'card'] as $key) {
                if (isset($pick[$key])) {
                    $input[$key] = $pick[$key];
                }
            }
            if (isset($pick['destinations'])) {
                if ($pick['destinations'] === []) {
                    continue;
                }
                $input['to'] = $any($pick['destinations']);
            }
            if (isset($pick['targets'])) {
                $input['target'] = $any($pick['targets']);
            }
            if (isset($pick['zones'])) {
                $input['zone'] = $any($pick['zones']);
            }
            if (isset($pick['choices'])) {
                $input['keep'] = $any($pick['choices']);
                unset($input['survivor']);
            }
            if (! empty($pick['items']) && mt_rand(0, 1)) {
                $input['item'] = $any($pick['items']);
            }
            // Un tueur aléatoire fouille souvent pour provoquer des rencontres.
            if ($side === Actor::KILLER && $state->phase === Phase::KillerActions && mt_rand(0, 2) === 0 && $state->killer['actionsLeft'] > 0) {
                $input = ['type' => 'killer.search'];
            }

            $result = $engine->handle($state, $input, $actor);
            $commands[] = [$input, $side];

            if ($observe) {
                $observe($state, $result->state, $result->events);
            }

            $state = $result->state;
        }

        return ['state' => $state, 'commands' => $commands];
    }

    public function test_the_killer_never_learns_a_hidden_position(): void
    {
        $checks = 0;
        $finished = 0;

        for ($g = 0; $g < self::games(); $g++) {
            $engine = self::engine("fuite-{$g}");

            $justified = []; // Survivants légitimement révélés pendant ce tour du Tueur

            $result = self::randomGame($engine, $g, function (GameState $before, GameState $after, array $events) use (&$checks, &$justified) {
                $view = Projector::forKiller($after);

                foreach ($events as $event) {
                    if ($event->type === 'turn.started' && $event->payload['side'] === Actor::SURVIVORS) {
                        $justified = [];
                    }
                    if ($event->type === 'encounter.started') {
                        $justified = [...$justified, ...$event->payload['survivors']];
                    }
                    if ($event->type === 'survivor.panicked') {
                        $justified[] = $event->payload['survivor'];
                    }
                }

                foreach ($view['survivors'] as $id => $survivor) {
                    $checks++;
                    if ($survivor['location'] !== null) {
                        // Seule une position révélée (rencontre ou panique), et exacte, peut apparaître.
                        $this->assertContains($id, $justified, "{$id} révélé sans raison.");
                        $this->assertSame($after->survivors[$id]['location'], $survivor['location']);
                    }
                    $this->assertArrayNotHasKey('items', $survivor);
                }

                if (in_array($after->phase, [Phase::SurvivorsActions, Phase::SurvivorsDiscover], true)) {
                    $this->assertSame([], $view['noise'], 'Bruits visibles avant leur annonce.');
                }

                foreach ($events as $event) {
                    /** @var GameEvent $event */
                    if ($event->visibleTo(Actor::KILLER) && str_starts_with($event->type, 'survivor.')) {
                        $this->assertArrayNotHasKey('to', $event->payload, "Fuite dans {$event->type}");
                        $this->assertArrayNotHasKey('path', $event->payload, "Fuite dans {$event->type}");
                        $this->assertArrayNotHasKey('location', $event->payload, "Fuite dans {$event->type}");
                        $this->assertArrayNotHasKey('card', $event->payload, "Fuite dans {$event->type}");
                    }
                }

                foreach (['trap', 'firecrackers', 'discovering', 'secret_map', 'items'] as $hidden) {
                    $this->assertArrayNotHasKey($hidden, $view, "Le Tueur voit {$hidden}.");
                }

                $survivorsView = Projector::forSurvivors($after);
                $this->assertArrayNotHasKey('hand', $survivorsView['killer']);

                if ($after->killer['stealth']) {
                    $this->assertNull($survivorsView['killer']['location'], 'Position du Tueur visible pendant sa furtivité.');
                    foreach ($events as $event) {
                        if ($event->visibleTo(Actor::SURVIVORS)) {
                            $this->assertNotSame('killer.stealth_moved', $event->type);
                        }
                    }
                }
            });

            $finished += $result['state']->isOver() ? 1 : 0;
        }

        $this->assertGreaterThan(10000, $checks);
        $this->assertGreaterThan(0, $finished, 'Aucune partie aléatoire ne s\'est terminée.');
    }

    public function test_replaying_the_commands_gives_the_same_state(): void
    {
        for ($g = 0; $g < 50; $g++) {
            $engine = self::engine("rejeu-{$g}");
            ['state' => $final, 'commands' => $commands] = self::randomGame($engine, 10_000 + $g);

            $replay = $engine->start(self::setup());
            foreach ($commands as [$input, $side]) {
                $replay = $engine->handle($replay, $input, $side === Actor::KILLER ? Actor::killer() : Actor::survivors())->state;
            }

            $this->assertSame($final->toArray(), $replay->toArray());
        }
    }

    public function test_state_survives_a_json_round_trip(): void
    {
        $engine = self::engine('json');
        ['state' => $state] = self::randomGame($engine, 42);

        $copy = GameState::fromArray(json_decode(json_encode($state->toArray()), true));

        $this->assertSame($state->toArray(), $copy->toArray());
    }

    public function test_random_games_never_get_stuck(): void
    {
        $outcomes = ['killer' => 0, 'survivors' => 0, 'running' => 0];

        for ($g = 0; $g < 200; $g++) {
            ['state' => $state] = self::randomGame(self::engine("blocage-{$g}"), 20_000 + $g);
            $outcomes[$state->winner ?? 'running']++;
        }

        // Pas d'exception "Partie bloquée" : chaque phase propose toujours une action.
        $this->assertSame(200, array_sum($outcomes));
    }
}
