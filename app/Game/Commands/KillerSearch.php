<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\Phase;
use App\Game\TurnContext;
use App\Game\TurnFlow;

/**
 * Le Tueur fouille son lieu (une action). Le serveur répond honnêtement à la place des
 * Survivants : s'il y en a, ils sont révélés et une rencontre commence (étape d'attaque).
 */
final class KillerSearch implements Command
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
        $location = $s->killer['location'];

        if ($s->killer['actionsLeft'] <= 0) {
            TurnContext::fail('no_actions_left', 'Plus d\'action ce tour-ci.');
        }

        $s->killer['actionsLeft']--;
        TurnFlow::killerSearch($ctx);
    }
}
