<?php

namespace App\Exceptions;

use RuntimeException;

/** Le client a agi sur une version périmée de la partie : il doit se resynchroniser (HTTP 409). */
final class StaleGameVersion extends RuntimeException
{
    public function __construct(public readonly int $current)
    {
        parent::__construct('La partie a changé entre-temps. Recharge l\'état et réessaie.');
    }
}
