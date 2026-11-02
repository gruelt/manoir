<?php

namespace App\Game\Board;

use InvalidArgumentException;

/**
 * Graphe d'un plateau, indépendant d'Eloquent.
 *
 * Utilisé par l'éditeur (validation) et plus tard par le moteur de règles
 * (déplacements, distances, passages secrets, blocages).
 */
final class Board
{
    public const OPEN = 'open';

    public const DOOR = 'door';

    public const SECRET_1 = 'secret_1';

    public const SECRET_2 = 'secret_2';

    public const LINK_TYPES = [self::OPEN, self::DOOR, self::SECRET_1, self::SECRET_2];

    /** @var array<string, array{zone: string, item: bool, radio: bool, exit: string|null, name: string}> */
    private array $locations = [];

    /** @var array<string, array<string, string>> adjacence : code => [voisin => type] */
    private array $adjacency = [];

    /** @var list<array{from: string, to: string, type: string}> */
    private array $links = [];

    /**
     * @param  array<string, array{zone?: string, item?: bool, radio?: bool, exit?: string|null, name?: string}>  $locations
     * @param  iterable<array{from: string, to: string, type: string}>  $links
     */
    public function __construct(array $locations, iterable $links)
    {
        foreach ($locations as $code => $data) {
            $code = (string) $code;
            $this->locations[$code] = [
                'zone' => (string) ($data['zone'] ?? ''),
                'item' => (bool) ($data['item'] ?? false),
                'radio' => (bool) ($data['radio'] ?? false),
                'exit' => $data['exit'] ?? null,
                'name' => (string) ($data['name'] ?? $code),
            ];
            $this->adjacency[$code] = [];
        }

        foreach ($links as $link) {
            $this->links[] = ['from' => (string) $link['from'], 'to' => (string) $link['to'], 'type' => (string) $link['type']];

            // Les liaisons vers des lieux inconnus sont conservées dans links()
            // pour que le validateur puisse les signaler, mais pas dans le graphe.
            if (isset($this->locations[$link['from']], $this->locations[$link['to']]) && $link['from'] !== $link['to']) {
                $this->adjacency[$link['from']][$link['to']] = $link['type'];
                $this->adjacency[$link['to']][$link['from']] = $link['type'];
            }
        }
    }

    /** @return list<string> */
    public function codes(): array
    {
        return array_map('strval', array_keys($this->locations));
    }

    public function has(string $code): bool
    {
        return isset($this->locations[$code]);
    }

    /** @return array{zone: string, item: bool, radio: bool, exit: string|null, name: string} */
    public function location(string $code): array
    {
        return $this->locations[$code] ?? throw new InvalidArgumentException("Lieu inconnu : {$code}");
    }

    /** @return list<array{from: string, to: string, type: string}> */
    public function links(): array
    {
        return $this->links;
    }

    public function linkType(string $a, string $b): ?string
    {
        return $this->adjacency[$a][$b] ?? null;
    }

    /**
     * Voisins directs d'un lieu.
     *
     * @param  bool  $secretPassages  inclure les passages secrets (lampe torche ou capacité)
     * @param  list<string>  $blockedDoors  portes bloquées, au format "A|B" (voir doorKey())
     * @return list<string>
     */
    public function neighbors(string $code, bool $secretPassages = false, array $blockedDoors = []): array
    {
        $result = [];

        foreach ($this->adjacency[$code] ?? [] as $other => $type) {
            $other = (string) $other;

            if (! $secretPassages && in_array($type, [self::SECRET_1, self::SECRET_2], true)) {
                continue;
            }

            if ($type === self::DOOR && in_array(self::doorKey($code, $other), $blockedDoors, true)) {
                continue;
            }

            $result[] = $other;
        }

        sort($result);

        return $result;
    }

    /**
     * Distance en pas (BFS), null si inatteignable.
     *
     * @param  list<string>  $blockedDoors
     */
    public function distance(string $from, string $to, bool $secretPassages = false, array $blockedDoors = []): ?int
    {
        if (! $this->has($from) || ! $this->has($to)) {
            return null;
        }

        $seen = [$from => 0];
        $queue = [$from];

        while ($queue !== []) {
            $current = array_shift($queue);

            if ($current === $to) {
                return $seen[$current];
            }

            foreach ($this->neighbors($current, $secretPassages, $blockedDoors) as $next) {
                if (! isset($seen[$next])) {
                    $seen[$next] = $seen[$current] + 1;
                    $queue[] = $next;
                }
            }
        }

        return null;
    }

    /**
     * Plus court chemin (sans le lieu de départ), null si inatteignable.
     *
     * @param  list<string>  $blockedDoors
     * @return list<string>|null
     */
    public function shortestPath(string $from, string $to, bool $secretPassages = false, array $blockedDoors = []): ?array
    {
        if (! $this->has($from) || ! $this->has($to)) {
            return null;
        }

        $previous = [$from => null];
        $queue = [$from];

        while ($queue !== []) {
            $current = array_shift($queue);

            if ($current === $to) {
                $path = [];
                for ($c = $to; $c !== $from; $c = $previous[$c]) {
                    array_unshift($path, $c);
                }

                return $path;
            }

            foreach ($this->neighbors($current, $secretPassages, $blockedDoors) as $next) {
                if (! array_key_exists($next, $previous)) {
                    $previous[$next] = $current;
                    $queue[] = $next;
                }
            }
        }

        return null;
    }

    /**
     * Lieux atteignables depuis $from.
     *
     * @return list<string>
     */
    public function reachableFrom(string $from, bool $secretPassages = false): array
    {
        if (! $this->has($from)) {
            return [];
        }

        $seen = [$from => true];
        $stack = [$from];

        while ($stack !== []) {
            foreach ($this->neighbors(array_pop($stack), $secretPassages) as $next) {
                if (! isset($seen[$next])) {
                    $seen[$next] = true;
                    $stack[] = $next;
                }
            }
        }

        return array_map('strval', array_keys($seen));
    }

    /** @return list<string> */
    public function codesWhere(callable $predicate): array
    {
        $codes = [];

        foreach ($this->locations as $code => $data) {
            if ($predicate($data)) {
                $codes[] = (string) $code;
            }
        }

        return $codes;
    }

    /** Clé canonique d'une porte, indépendante du sens. */
    public static function doorKey(string $a, string $b): string
    {
        return strcmp($a, $b) < 0 ? "{$a}|{$b}" : "{$b}|{$a}";
    }
}
