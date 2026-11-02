<?php

namespace App\Game\Commands;

use App\Game\Actor;
use App\Game\Phase;
use App\Game\TurnContext;

/**
 * Une commande de jeu. Le format reçu de l'API est un tableau :
 * { "type": "survivor.move", "survivor": "S1", "path": ["B2", "B3"] }.
 */
interface Command
{
    /** @return list<Phase> phases où la commande est permise */
    public function phases(): array;

    /** Camp autorisé à envoyer la commande. */
    public function side(): string;

    /**
     * Valide puis applique la commande sur $ctx->state (une copie).
     * Lève IllegalAction si les règles l'interdisent.
     *
     * @param  array<string, mixed>  $input
     */
    public function handle(TurnContext $ctx, array $input, Actor $actor): void;
}
