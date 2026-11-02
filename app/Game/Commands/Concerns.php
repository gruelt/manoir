<?php

namespace App\Game\Commands;

use App\Game\Abilities;
use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\ItemEffect;
use App\Game\TurnContext;

/** Vérifications et règles communes aux commandes des Survivants. */
trait Concerns
{
    /** @param array<string, mixed> $input */
    private function survivor(TurnContext $ctx, array $input, Actor $actor): string
    {
        $id = (string) ($input['survivor'] ?? '');

        if (! isset($ctx->state->survivors[$id])) {
            TurnContext::fail('unknown_survivor', "Survivant inconnu : {$id}.");
        }

        if (! $actor->controls($id)) {
            TurnContext::fail('not_your_survivor', "Tu ne contrôles pas {$id}.");
        }

        if ($ctx->state->survivors[$id]['health'] <= 0) {
            TurnContext::fail('survivor_eliminated', "{$id} est éliminé.");
        }

        return $id;
    }

    private function mustNotHaveActed(TurnContext $ctx, string $id): void
    {
        if ($ctx->state->survivors[$id]['acted']) {
            TurnContext::fail('already_acted', "{$id} a déjà agi pendant cette manche.");
        }
    }

    /**
     * Le Tueur est-il visiblement dans ce lieu ? Pendant sa furtivité les Survivants l'ignorent :
     * le moteur ne doit pas refuser l'action (ce serait une fuite d'information).
     */
    private function killerVisiblyAt(TurnContext $ctx, string $location): bool
    {
        return ! $ctx->state->killer['stealth'] && $ctx->state->killer['location'] === $location;
    }

    /** Un Survivant reçoit une carte (fouille ou découverte). */
    private function receive(TurnContext $ctx, string $id, string $code, string $source): void
    {
        $s = $ctx->state;
        $card = $s->itemCards[$code] ?? ['effect' => null, 'noisy' => false];
        $effect = $card['effect'];

        if ($effect === ItemEffect::KEY) {
            $s->keys++;
            $ctx->emit('survivor.found_key', GameEvent::SURVIVORS, ['survivor' => $id, 'card' => $code, 'keys' => $s->keys]);
            $ctx->emit('keys.changed', GameEvent::PUBLIC, ['keys' => $s->keys]);
        } elseif ($effect === ItemEffect::SECRET_MAP) {
            $s->secretMap = true;
            $ctx->emit('survivor.found_map', GameEvent::SURVIVORS, ['survivor' => $id, 'card' => $code]);
        } elseif (count($s->survivors[$id]['items']) < Abilities::inventorySize($s, $id, $ctx->config)) {
            $s->survivors[$id]['items'][] = $code;
            $ctx->emit('survivor.found_item', GameEvent::SURVIVORS, ['survivor' => $id, 'card' => $code, 'source' => $source]);
        } else {
            $ctx->emit('survivor.discarded_item', GameEvent::SURVIVORS, ['survivor' => $id, 'card' => $code, 'reason' => 'inventory_full']);
        }

        if ($card['noisy']) {
            $location = $s->survivors[$id]['location'];
            $s->addNoise($location);
            $ctx->emit('survivor.made_noise', GameEvent::SURVIVORS, ['survivor' => $id, 'location' => $location]);
        }
    }
}
