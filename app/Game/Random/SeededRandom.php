<?php

namespace App\Game\Random;

/**
 * Hasard déterministe : la n-ième valeur ne dépend que de la seed de la partie et de n.
 * Le compteur vit dans l'état de la partie, donc rejouer les commandes redonne
 * exactement les mêmes dés et les mêmes mélanges.
 */
final class SeededRandom
{
    public function __construct(
        private readonly string $seed,
        private int $counter = 0,
    ) {}

    public function counter(): int
    {
        return $this->counter;
    }

    /** Entier uniforme dans [min, max]. */
    public function int(int $min, int $max): int
    {
        $span = $max - $min + 1;
        $value = hexdec(substr(hash('sha256', $this->seed.':'.$this->counter++), 0, 12));

        return $min + (int) ($value % $span);
    }

    /**
     * Mélange de Fisher-Yates.
     *
     * @template T
     *
     * @param  list<T>  $items
     * @return list<T>
     */
    public function shuffle(array $items): array
    {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = $this->int(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }
}
