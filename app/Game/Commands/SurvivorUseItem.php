<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\ItemEffect;
use App\Game\Phase;
use App\Game\TurnContext;

/**
 * Utiliser un objet actif (action de la manche). Objet défaussé sauf s'il est permanent.
 * Entrée : survivor, item, et selon l'objet "target" (Survivant du lieu) ou "to" (lieu).
 */
final class SurvivorUseItem implements Command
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

        $code = (string) ($input['item'] ?? '');
        $index = array_search($code, $s->survivors[$id]['items'], true);
        $effect = $s->itemEffect($code);

        if ($index === false) {
            TurnContext::fail('no_such_item', "{$id} ne porte pas {$code}.");
        }

        if (! in_array($effect, ItemEffect::ACTIVE, true)) {
            TurnContext::fail('not_usable', 'Cet objet ne s\'utilise pas ainsi.');
        }

        $here = $s->survivors[$id]['location'];

        switch ($effect) {
            case ItemEffect::BANDAGE:
            case ItemEffect::CALM:
                $target = (string) ($input['target'] ?? $id);
                if (! in_array($target, $s->survivorsAt($here), true)) {
                    TurnContext::fail('target_not_here', "{$target} n'est pas dans le même lieu.");
                }
                if ($effect === ItemEffect::BANDAGE) {
                    if ($s->survivors[$target]['health'] >= $ctx->config->survivorHealth) {
                        TurnContext::fail('not_wounded', "{$target} n'est pas blessé.");
                    }
                    $s->survivors[$target]['health']++;
                    $ctx->emit('survivor.healed', GameEvent::PUBLIC, ['survivor' => $target, 'health' => $s->survivors[$target]['health']]);
                } else {
                    $s->survivors[$target]['fear'] = 0;
                    $ctx->emit('fear.removed', GameEvent::PUBLIC, ['survivor' => $target]);
                }
                break;

            case ItemEffect::TRAP:
                $s->trap = $here;
                $ctx->emit('trap.set', GameEvent::SURVIVORS, ['survivor' => $id, 'location' => $here]);
                break;

            case ItemEffect::FIRECRACKER:
                $to = (string) ($input['to'] ?? $here);
                if ($to !== $here && ! in_array($to, $ctx->board->neighbors($here), true)) {
                    TurnContext::fail('too_far', 'Le pétard se lance dans le lieu ou un lieu voisin.');
                }
                if (! in_array($to, $s->firecrackers, true)) {
                    $s->firecrackers[] = $to;
                }
                $ctx->emit('firecracker.thrown', GameEvent::SURVIVORS, ['survivor' => $id, 'location' => $to]);
                break;
        }

        if (! ($s->itemCards[$code]['permanent'] ?? false)) {
            array_splice($s->survivors[$id]['items'], $index, 1);
        }

        $s->survivors[$id]['acted'] = true;
        $ctx->emit('survivor.used_item', GameEvent::SURVIVORS, ['survivor' => $id, 'card' => $code]);
    }
}
