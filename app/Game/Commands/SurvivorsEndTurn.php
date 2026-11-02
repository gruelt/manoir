<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\Phase;
use App\Game\TurnContext;
use App\Game\TurnFlow;

/** Fin des actions des Survivants (chacun doit avoir agi ou passé) : place à la découverte. */
final class SurvivorsEndTurn implements Command
{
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
        $waiting = array_values(array_filter($ctx->state->aliveSurvivors(), fn ($id) => ! $ctx->state->survivors[$id]['acted']));

        if ($waiting !== []) {
            TurnContext::fail('survivors_must_act', 'Encore à jouer : '.implode(', ', $waiting).'.');
        }

        TurnFlow::startDiscover($ctx);
    }
}
