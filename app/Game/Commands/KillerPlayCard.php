<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\Effects\KillerEffect;
use App\Game\GameEvent;
use App\Game\Phase;
use App\Game\TurnContext;

/**
 * Jouer une carte de compétence. Le coût se paie en défaussant d'AUTRES cartes
 * ("discard" = codes préférés). Fenêtres : rapide avant la spéciale, spéciale à la place
 * des deux actions, lente après les actions et sans rencontre, attaque en début de rencontre.
 */
final class KillerPlayCard implements Command
{
    public function phases(): array
    {
        return [Phase::KillerActions, Phase::EncounterAttack];
    }

    public function side(): string
    {
        return Actor::KILLER;
    }

    public function handle(TurnContext $ctx, array $input, Actor $actor): void
    {
        $s = $ctx->state;
        $code = (string) ($input['card'] ?? '');
        $index = array_search($code, $s->killer['hand'], true);

        if ($index === false) {
            TurnContext::fail('not_in_hand', 'Cette carte n\'est pas dans ta main.');
        }

        $card = $s->killerCards[$code] ?? ['effect' => null, 'speed' => null, 'cost' => 0, 'params' => []];

        if ($card['effect'] === null) {
            TurnContext::fail('no_effect', 'Cette carte n\'a pas encore d\'effet programmé.');
        }

        if ($why = KillerEffect::allowedNow($s, $ctx->config, $card['speed'])) {
            TurnContext::fail('wrong_timing', $why);
        }

        if (count($s->killer['hand']) - 1 < $card['cost']) {
            TurnContext::fail('cannot_pay', "Il faut défausser {$card['cost']} autre(s) carte(s).");
        }

        // La carte quitte la main, puis le coût est payé avec les autres.
        array_splice($s->killer['hand'], $index, 1);
        $s->killer['discard'][] = $code;
        $ctx->emit('killer.played_card', GameEvent::PUBLIC, ['card' => $code, 'name' => $card['name'] ?? $code, 'effect' => $card['effect'], 'speed' => $card['speed']]);

        if ($card['cost'] > 0) {
            $preferred = array_values(array_map('strval', (array) ($input['discard'] ?? [])));
            \App\Game\TurnFlow::discardKillerCards($ctx, $card['cost'], $preferred);
        }

        match ($card['speed']) {
            'special' => $s->killer['specialUsed'] = true,
            'slow' => $s->killer['slowUsed'] = true,
            default => null,
        };

        KillerEffect::apply($ctx, $card['effect'], $card['params'] ?? [], $input);

        // Une carte spéciale remplace les actions du tour.
        if ($card['speed'] === 'special') {
            $s->killer['actionsLeft'] = 0;
        }
    }
}
