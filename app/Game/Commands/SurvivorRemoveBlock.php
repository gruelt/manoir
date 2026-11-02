<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\Board\Board;
use App\Game\GameEvent;
use App\Game\Phase;
use App\Game\TurnContext;

/**
 * Dégager une porte bloquée du lieu du Survivant (vers "to"). Le Tueur est informé de la porte,
 * ce qui lui indique qu'un Survivant se trouve d'un côté ou de l'autre.
 */
final class SurvivorRemoveBlock implements Command
{
    use Concerns;

    public function phases(): array
    {
        return [Phase::SurvivorsActions];
    }

    public function side(): string
    {
        return Actor::SURVIVORS;
    }

    public function handle(TurnContext $ctx, array $input, Actor $actor): void
    {
        $s = $ctx->state;
        $id = $this->survivor($ctx, $input, $actor);
        $this->mustNotHaveActed($ctx, $id);
        $door = Board::doorKey($s->survivors[$id]['location'], (string) ($input['to'] ?? ''));

        if (! in_array($door, $s->blocks, true)) {
            TurnContext::fail('not_blocked', 'Cette porte n\'est pas bloquée.');
        }

        $s->blocks = array_values(array_diff($s->blocks, [$door]));
        $s->survivors[$id]['acted'] = true;
        $ctx->emit('block.removed', GameEvent::PUBLIC, ['door' => $door, 'by' => Actor::SURVIVORS]);
    }
}
