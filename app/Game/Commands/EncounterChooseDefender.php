<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\Phase;
use App\Game\TurnContext;

/** Les Survivants désignent qui défend contre l'attaque en cours. */
final class EncounterChooseDefender implements Command
{
    use Concerns;

    public function phases(): array
    {
        return [Phase::EncounterDefender];
    }

    public function side(): string
    {
        return Actor::SURVIVORS;
    }

    public function handle(TurnContext $ctx, array $input, Actor $actor): void
    {
        $id = $this->survivor($ctx, $input, $actor);

        if (! in_array($id, $ctx->state->encounter['remaining'], true)) {
            TurnContext::fail('not_in_encounter', "{$id} ne peut pas défendre dans cette rencontre.");
        }

        $ctx->state->encounter['defender'] = $id;
        $ctx->state->phase = Phase::EncounterRoll;
        $ctx->emit('encounter.defender_chosen', GameEvent::PUBLIC, ['survivor' => $id]);
    }
}
