<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\Phase;
use App\Game\TurnContext;
use App\Game\TurnFlow;

/**
 * Découverte, en fin de tour des Survivants : un Survivant pioche 2 cartes de découverte
 * ("survivor"), puis l'équipe en garde une ("keep" = index). L'autre est défaussée.
 */
final class SurvivorsDiscover implements Command
{
    use Concerns;

    public function phases(): array
    {
        return [Phase::SurvivorsDiscover];
    }

    public function side(): string
    {
        return Actor::SURVIVORS;
    }

    public function handle(TurnContext $ctx, array $input, Actor $actor): void
    {
        $s = $ctx->state;

        if ($s->discovering === null) {
            $id = $this->survivor($ctx, $input, $actor);
            $cards = array_splice($s->discoverDeck, 0, $ctx->config->discoverDraw);
            $s->discovering = ['survivor' => $id, 'cards' => $cards];
            $ctx->emit('discover.drawn', GameEvent::SURVIVORS, ['survivor' => $id, 'cards' => $cards]);
            $ctx->emit('discover_deck.size', GameEvent::PUBLIC, ['size' => count($s->discoverDeck)]);

            return;
        }

        $id = $s->discovering['survivor'];
        if (! $actor->controls($id)) {
            TurnContext::fail('not_your_survivor', "C'est au joueur de {$id} de choisir.");
        }

        $index = (int) ($input['keep'] ?? -1);
        $cards = $s->discovering['cards'];

        if (! isset($cards[$index])) {
            TurnContext::fail('invalid_choice', 'Choisis une des cartes piochées.');
        }

        $this->receive($ctx, $id, $cards[$index], 'discover');
        $s->discovering = null;

        TurnFlow::endSurvivorTurn($ctx);
    }
}
