<?php

namespace App\Game\Commands;

use App\Game\Abilities;
use App\Game\Actor;
use App\Game\GameEvent;
use App\Game\Phase;
use App\Game\TurnContext;

/**
 * Déplacement d'un Survivant : jusqu'à N pas (2 par défaut) de lieu adjacent en lieu adjacent.
 * Les portes bloquées arrêtent le mouvement ; les passages secrets demandent une lumière ou la capacité adaptée.
 * Le Tueur ne bloque pas le passage. Mouvement silencieux et invisible pour le Tueur.
 * Entrée : "path" (liste de lieux) ou "to" (destination, chemin le plus court).
 */
final class SurvivorMove implements Command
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

        $path = array_values(array_map('strval', (array) ($input['path'] ?? [])));
        $secret = Abilities::canUseSecretPassages($ctx->state, $id);
        $steps = Abilities::steps($ctx->state, $id, $ctx->config);

        // Raccourci pour le front : "to" seul = plus court chemin.
        if ($path === [] && isset($input['to'])) {
            $from = $ctx->state->survivors[$id]['location'];
            $path = $ctx->board->shortestPath($from, (string) $input['to'], $secret, $ctx->state->blocks) ?? [];
        }

        if ($path === [] || count($path) > $steps) {
            TurnContext::fail('invalid_path', "Chemin de 1 à {$steps} pas attendu.");
        }

        $current = $ctx->state->survivors[$id]['location'];

        foreach ($path as $next) {
            if (! in_array($next, $ctx->board->neighbors($current, $secret, $ctx->state->blocks), true)) {
                TurnContext::fail('not_adjacent', "{$next} n'est pas accessible depuis {$current}.");
            }
            $current = $next;
        }

        $ctx->state->survivors[$id]['location'] = $current;
        $ctx->state->survivors[$id]['acted'] = true;

        $ctx->emit('survivor.moved', GameEvent::SURVIVORS, ['survivor' => $id, 'path' => $path, 'to' => $current]);
    }
}
