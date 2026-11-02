<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\Phase;
use App\Game\TurnContext;

/**
 * Le Survivant renonce à son action (utilisé aussi par le minuteur de tour).
 * Règle maison : n'existe pas dans le jeu physique.
 */
final class SurvivorPass implements Command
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

        $ctx->state->survivors[$id]['acted'] = true;
        $ctx->emit('survivor.passed', GameEvent::SURVIVORS, ['survivor' => $id]);
    }
}
