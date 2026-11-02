<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\Phase;
use App\Game\TurnContext;

/** Le Tueur passe à l'attaque (après avoir éventuellement joué des cartes d'attaque). */
final class EncounterAttack implements Command
{
    public function phases(): array
    {
        return [Phase::EncounterAttack];
    }

    public function side(): string
    {
        return Actor::KILLER;
    }

    public function handle(TurnContext $ctx, array $input, Actor $actor): void
    {
        $s = $ctx->state;
        $s->phase = Phase::EncounterDefender;
        $ctx->emit('encounter.attack', GameEvent::PUBLIC, [
            'strength' => $s->killer['strength'] + $s->killer['attackBonus'],
            'remaining' => $s->encounter['remaining'],
        ]);
    }
}
