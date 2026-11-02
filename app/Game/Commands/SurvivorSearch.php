<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\Phase;
use App\Game\TurnContext;

/**
 * Fouille : dans un lieu à objets, sans le Tueur. Pioche le sommet du deck de fouille.
 * Clé → compteur de clés (hors inventaire), carte secrète → réserve commune ;
 * objet → inventaire, défaussé s'il est plein.
 * Un objet bruyant fait du bruit, qu'il soit gardé ou non.
 */
final class SurvivorSearch implements Command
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
        $location = $s->survivors[$id]['location'];

        if (! $ctx->board->location($location)['item']) {
            TurnContext::fail('not_item_location', "On ne peut pas fouiller en {$location}.");
        }

        if ($this->killerVisiblyAt($ctx, $location)) {
            TurnContext::fail('killer_present', 'Impossible de fouiller sous les yeux du Tueur.');
        }

        if ($s->searchDeck === []) {
            TurnContext::fail('search_deck_empty', 'Il ne reste plus rien à trouver.');
        }

        $code = array_shift($s->searchDeck);
        $s->survivors[$id]['acted'] = true;
        $this->receive($ctx, $id, $code, 'search');

        $ctx->emit('search_deck.size', GameEvent::PUBLIC, ['size' => count($s->searchDeck)]);
    }
}
