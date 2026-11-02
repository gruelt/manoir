<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\ItemEffect;
use App\Game\Phase;
use App\Game\TurnContext;
use App\Game\TurnFlow;

/**
 * Le défenseur lance ses dés : (dés de défense - peur), au moins 0, + bonus d'objet (optionnel,
 * "item") + bonus du piège posé dans le lieu (consommé).
 * Total >= force du Tueur (+ cartes d'attaque) : repoussé, le Tueur défausse, la rencontre s'arrête.
 * Sinon : blessé (élimination = victoire du Tueur), puis le Tueur attaque le Survivant suivant.
 */
final class EncounterRoll implements Command
{
    use Concerns;

    public function phases(): array
    {
        return [Phase::EncounterRoll];
    }

    public function side(): string
    {
        return Actor::SURVIVORS;
    }

    public function handle(TurnContext $ctx, array $input, Actor $actor): void
    {
        $s = $ctx->state;
        $defender = $s->encounter['defender'];
        $location = $s->encounter['location'];

        if (! $actor->controls($defender)) {
            TurnContext::fail('not_your_survivor', "C'est au joueur de {$defender} de lancer les dés.");
        }

        // Objet de défense (optionnel)
        $itemBonus = 0;
        if (isset($input['item'])) {
            $code = (string) $input['item'];
            $index = array_search($code, $s->survivors[$defender]['items'], true);
            if ($index === false || $s->itemEffect($code) !== ItemEffect::DEFENSE) {
                TurnContext::fail('not_usable', 'Cet objet ne sert pas à se défendre.');
            }
            $itemBonus = (int) ($s->itemCards[$code]['params']['bonus'] ?? 1);
            if (! ($s->itemCards[$code]['permanent'] ?? false)) {
                array_splice($s->survivors[$defender]['items'], $index, 1);
            }
            // Utilisé face au Tueur : l'objet est montré, c'est public.
            $ctx->emit('encounter.item_used', GameEvent::PUBLIC, ['survivor' => $defender, 'card' => $code, 'bonus' => $itemBonus]);
        }

        // Piège posé dans le lieu de la rencontre : à usage unique.
        $trapBonus = 0;
        if ($s->trap === $location) {
            $trapBonus = $ctx->config->trapBonus;
            $s->trap = null;
            $ctx->emit('trap.sprung', GameEvent::PUBLIC, ['location' => $location]);
        }

        $count = max(0, $ctx->config->defenseDice - $s->survivors[$defender]['fear']);
        $faces = $ctx->config->defenseDieFaces;
        $dice = [];
        for ($i = 0; $i < $count; $i++) {
            $dice[] = $faces[$ctx->roll(0, count($faces) - 1)];
        }
        $total = array_sum($dice) + $itemBonus + $trapBonus;
        $strength = $s->killer['strength'] + $s->killer['attackBonus'];
        $repelled = $total >= $strength;

        $ctx->emit('encounter.dice_rolled', GameEvent::PUBLIC, [
            'survivor' => $defender, 'dice' => $dice, 'bonus' => $itemBonus + $trapBonus,
            'total' => $total, 'strength' => $strength, 'repelled' => $repelled,
        ]);

        $s->encounter['remaining'] = array_values(array_diff($s->encounter['remaining'], [$defender]));
        $s->encounter['defender'] = null;

        if ($repelled) {
            TurnFlow::discardKillerCards($ctx, $ctx->config->repelDiscard);
            $ctx->emit('encounter.repelled', GameEvent::PUBLIC, ['survivor' => $defender]);
            $this->startEscape($ctx);

            return;
        }

        $s->survivors[$defender]['health']--;
        $health = $s->survivors[$defender]['health'];
        $ctx->emit('survivor.wounded', GameEvent::PUBLIC, ['survivor' => $defender, 'health' => $health]);

        if ($health <= 0) {
            $ctx->emit('survivor.eliminated', GameEvent::PUBLIC, ['survivor' => $defender]);
            TurnFlow::finish($ctx, Actor::KILLER, 'survivor_eliminated');

            return;
        }

        if ($s->encounter['remaining'] !== []) {
            $s->phase = Phase::EncounterAttack; // le Tueur attaque le Survivant suivant
            $ctx->emit('encounter.next_attack', GameEvent::PUBLIC, ['remaining' => $s->encounter['remaining']]);

            return;
        }

        $this->startEscape($ctx);
    }

    /** Après la rencontre, chaque Survivant présent peut faire un pas (ou rester). */
    private function startEscape(TurnContext $ctx): void
    {
        $s = $ctx->state;
        $s->encounter['escaping'] = $s->survivorsAt($s->encounter['location']);
        $s->encounter['remaining'] = [];

        if ($s->encounter['escaping'] === []) {
            TurnFlow::endKillerTurn($ctx);

            return;
        }

        $s->phase = Phase::EncounterEscape;
    }
}
