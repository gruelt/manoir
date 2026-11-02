<?php

namespace App\Game\Commands;

use App\Game\Abilities;
use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\ItemEffect;
use App\Game\Phase;
use App\Game\TurnContext;

/**
 * Réparer la radio : au lieu de la radio, sans le Tueur, une fois par manche pour toute l'équipe.
 * +1 (+1 avec une trousse à outils, +1 pour la capacité « mécanicien »). Toujours bruyant.
 * Radio réparée : les secours arrivent dans N manches.
 */
final class SurvivorRepair implements Command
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

        if (! $ctx->board->location($location)['radio']) {
            TurnContext::fail('not_radio', 'La radio n\'est pas ici.');
        }

        if ($this->killerVisiblyAt($ctx, $location)) {
            TurnContext::fail('killer_present', 'Impossible de réparer sous les yeux du Tueur.');
        }

        if ($s->repairedThisRound) {
            TurnContext::fail('already_repaired', 'La radio a déjà été réparée pendant cette manche.');
        }

        if ($s->rescue !== null) {
            TurnContext::fail('radio_done', 'La radio fonctionne déjà : les secours arrivent.');
        }

        $gain = 1
            + ($s->survivorHas($id, ItemEffect::TOOLKIT) ? 1 : 0)
            + (Abilities::has($s, $id, Abilities::MECHANIC) ? 1 : 0);

        $s->repair = min($ctx->config->repairNeeded, $s->repair + $gain);
        $s->repairedThisRound = true;
        $s->survivors[$id]['acted'] = true;
        $s->addNoise($location);

        $ctx->emit('survivor.repaired', GameEvent::SURVIVORS, ['survivor' => $id, 'gain' => $gain]);
        $ctx->emit('radio.progress', GameEvent::PUBLIC, ['repair' => $s->repair, 'needed' => $ctx->config->repairNeeded]);

        if ($s->repair >= $ctx->config->repairNeeded) {
            $s->rescue = $ctx->config->rescueRounds;
            $ctx->emit('radio.repaired', GameEvent::PUBLIC, ['rounds_left' => $s->rescue]);
        }
    }
}
