<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\Board\Board;
use App\Game\GameEvent;
use App\Game\Phase;
use App\Game\TurnContext;

/**
 * Déplacement du Tueur : 1 pas, coûte une action. Il franchit les portes bloquées
 * et retire le blocage. Pas de passage secret. Son chemin est public.
 */
final class KillerMove implements Command
{
    public function phases(): array
    {
        return [Phase::KillerActions];
    }

    public function side(): string
    {
        return Actor::KILLER;
    }

    public function handle(TurnContext $ctx, array $input, Actor $actor): void
    {
        $s = $ctx->state;
        $from = $s->killer['location'];
        $to = (string) ($input['to'] ?? '');

        if ($s->killer['actionsLeft'] <= 0) {
            TurnContext::fail('no_actions_left', 'Plus d\'action ce tour-ci.');
        }

        if (! in_array($to, $ctx->board->neighbors($from), true)) {
            TurnContext::fail('not_adjacent', "{$to} n'est pas adjacent à {$from}.");
        }

        $door = Board::doorKey($from, $to);
        if (in_array($door, $s->blocks, true)) {
            $s->blocks = array_values(array_diff($s->blocks, [$door]));
            $ctx->emit('block.removed', GameEvent::PUBLIC, ['door' => $door, 'by' => Actor::KILLER]);
        }

        $s->killer['location'] = $to;
        $s->killer['actionsLeft']--;
        $ctx->emit('killer.moved', GameEvent::PUBLIC, ['from' => $from, 'to' => $to]);
    }
}
