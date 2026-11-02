<?php

namespace App\Game;

use DomainException;

/**
 * Commande refusée par les règles. Le code est stable et lisible par le front
 * (ex. "not_adjacent", "killer_present", "wrong_phase").
 */
final class IllegalAction extends DomainException
{
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }
}
