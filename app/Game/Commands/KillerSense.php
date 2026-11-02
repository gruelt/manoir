<?php

namespace App\Game\Commands;

use App\Game\Abilities;
use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\Phase;
use App\Game\TurnContext;

/**
 * « Sentir » (une action) : y a-t-il au moins un Survivant dans cette zone de couleur ?
 * Réponse oui/non calculée par le serveur ; la capacité « insaisissable » n'est jamais comptée.
 */
final class KillerSense implements Command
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
        $zone = (string) ($input['zone'] ?? '');

        if (! in_array($zone, ['red', 'blue', 'green'], true)) {
            TurnContext::fail('unknown_zone', 'Zone attendue : red, blue ou green.');
        }

        if ($s->killer['actionsLeft'] <= 0) {
            TurnContext::fail('no_actions_left', 'Plus d\'action ce tour-ci.');
        }

        $present = false;
        foreach ($s->aliveSurvivors() as $id) {
            if (! Abilities::has($s, $id, Abilities::UNSENSED)
                && $ctx->board->location($s->survivors[$id]['location'])['zone'] === $zone) {
                $present = true;
                break;
            }
        }

        $s->killer['actionsLeft']--;
        $ctx->emit('killer.sensed', GameEvent::PUBLIC, ['zone' => $zone, 'present' => $present]);
    }
}
