<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\Phase;
use App\Game\TurnContext;
use App\Game\TurnFlow;

/**
 * Fin de rencontre : chaque Survivant présent fait un pas ou reste ("to" absent).
 * Le lieu d'arrivée reste caché au Tueur. Quand tous ont choisi, le tour du Tueur se termine.
 */
final class EncounterEscape implements Command
{
    use Concerns;

    public function phases(): array
    {
        return [Phase::EncounterEscape];
    }

    public function side(): string
    {
        return Actor::SURVIVORS;
    }

    public function handle(TurnContext $ctx, array $input, Actor $actor): void
    {
        $s = $ctx->state;
        $id = $this->survivor($ctx, $input, $actor);

        if (! in_array($id, $s->encounter['escaping'], true)) {
            TurnContext::fail('not_escaping', "{$id} n'a pas de fuite à jouer.");
        }

        $to = isset($input['to']) ? (string) $input['to'] : null;
        $from = $s->survivors[$id]['location'];

        if ($to !== null) {
            if (! in_array($to, $ctx->board->neighbors($from, false, $s->blocks), true)) {
                TurnContext::fail('not_adjacent', "{$to} n'est pas accessible depuis {$from}.");
            }

            $s->survivors[$id]['location'] = $to;
            unset($s->revealed[$id]); // le Tueur ne sait pas où il est parti
        }

        $s->encounter['escaping'] = array_values(array_diff($s->encounter['escaping'], [$id]));
        $ctx->emit('survivor.escaped', GameEvent::SURVIVORS, ['survivor' => $id, 'to' => $to ?? $from]);
        $ctx->emit('survivor.escape_done', GameEvent::PUBLIC, ['survivor' => $id]);

        if ($s->encounter['escaping'] === []) {
            TurnFlow::endKillerTurn($ctx);
        }
    }
}
