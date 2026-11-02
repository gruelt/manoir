<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\Phase;
use App\Game\TurnContext;
use App\Game\TurnFlow;

/** Le Tueur termine son tour (actions restantes perdues). */
final class KillerEndTurn implements Command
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
        TurnFlow::endKillerTurn($ctx);
    }
}
