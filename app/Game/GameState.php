<?php

namespace App\Game;

/**
 * État complet et autoritaire d'une partie. Uniquement des tableaux et scalaires :
 * une copie (clone) est une vraie copie, et l'état se sérialise en JSON tel quel
 * (colonne games.state).
 *
 * Ne jamais l'envoyer à un client : passer par Projection\Projector.
 */
final class GameState
{
    public int $round = 1;

    public Phase $phase = Phase::SurvivorsActions;

    public ?string $winner = null;      // 'killer' | 'survivors'

    public ?string $winReason = null;

    /**
     * @var array{location: string, level: int, strength: int, actionsLeft: int, hand: list<string>, deck: list<string>, discard: list<string>,
     *            stealth: bool, specialUsed: bool, slowUsed: bool, encounterThisTurn: bool, attackBonus: int, locked: array<int, list<string>>}
     */
    public array $killer;

    /** @var array<string, array{name: string, effect: string|null, speed: string|null, cost: int, params: array<string, mixed>}> cartes du Tueur par code */
    public array $killerCards = [];

    /**
     * @var array<string, array{character: string|null, ability: string|null, location: string, health: int, fear: int, items: list<string>, acted: bool}>
     */
    public array $survivors = [];

    /** @var array<string, array{name: string, type: string, noisy: bool, effect: string|null, permanent: bool, params: array<string, mixed>}> objets par code */
    public array $itemCards = [];

    /** @var list<string> lieux où un bruit a été fait pendant le tour des Survivants */
    public array $noise = [];

    /** @var list<string> lieux où un pétard a été lancé ce tour */
    public array $firecrackers = [];

    /** @var list<string> portes bloquées (Board::doorKey) */
    public array $blocks = [];

    public ?string $trap = null;

    public int $keys = 0;

    public bool $secretMap = false;

    public int $repair = 0;

    public bool $repairedThisRound = false;

    /** Manches restantes avant l'arrivée des secours (null = radio pas encore réparée). */
    public ?int $rescue = null;

    /** @var list<string> pioche de fouille (codes), sommet = index 0 */
    public array $searchDeck = [];

    /** @var list<string> pioche de découverte (codes), sommet = index 0 */
    public array $discoverDeck = [];

    /** @var array{survivor: string, cards: list<string>}|null tirage de découverte en attente de choix */
    public ?array $discovering = null;

    /**
     * Rencontre en cours.
     *
     * @var array{location: string, remaining: list<string>, defender: string|null, escaping: list<string>}|null
     */
    public ?array $encounter = null;

    /** @var array<string, string> Survivants révélés au Tueur pendant son tour : id => lieu */
    public array $revealed = [];

    public int $rngCounter = 0;

    public int $sequence = 0;

    public function survivorIds(): array
    {
        return array_keys($this->survivors);
    }

    /** @return list<string> Survivants encore en jeu */
    public function aliveSurvivors(): array
    {
        return array_values(array_filter(array_keys($this->survivors), fn ($id) => $this->survivors[$id]['health'] > 0));
    }

    /** @return list<string> */
    public function survivorsAt(string $location): array
    {
        return array_values(array_filter($this->aliveSurvivors(), fn ($id) => $this->survivors[$id]['location'] === $location));
    }

    public function addNoise(string $location): void
    {
        if (! in_array($location, $this->noise, true)) {
            $this->noise[] = $location;
        }
    }

    /** Effet d'un objet (null si inconnu). */
    public function itemEffect(string $code): ?string
    {
        return $this->itemCards[$code]['effect'] ?? null;
    }

    /** Le Survivant porte-t-il un objet ayant cet effet ? */
    public function survivorHas(string $id, string $effect): bool
    {
        foreach ($this->survivors[$id]['items'] as $code) {
            if ($this->itemEffect($code) === $effect) {
                return true;
            }
        }

        return false;
    }

    public function isOver(): bool
    {
        return $this->phase === Phase::Finished;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $data = get_object_vars($this);
        $data['phase'] = $this->phase->value;

        return $data;
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $state = new self;

        foreach ($data as $key => $value) {
            if (property_exists($state, $key)) {
                $state->{$key} = $key === 'phase' ? Phase::from($value) : $value;
            }
        }

        return $state;
    }
}
