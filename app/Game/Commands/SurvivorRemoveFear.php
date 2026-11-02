<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\Phase;
use App\Game\TurnContext;

/** Reprendre ses esprits : retire toute la peur du Survivant (son action de la manche). */
final class SurvivorRemoveFear implements Command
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
        $id = $this->survivor($ctx, $input, $actor);
        $this->mustNotHaveActed($ctx, $id);

        if ($ctx->state->survivors[$id]['fear'] === 0) {
            TurnContext::fail('no_fear', "{$id} n'a pas peur.");
        }

        $ctx->state->survivors[$id]['fear'] = 0;
        $ctx->state->survivors[$id]['acted'] = true;
        $ctx->emit('fear.removed', GameEvent::PUBLIC, ['survivor' => $id]);
    }
}
