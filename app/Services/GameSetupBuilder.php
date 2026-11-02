<?php

namespace App\Services;

use App\Game\Effects\KillerEffect;
use App\Game\ItemEffect;
use App\Models\Card;
use App\Models\Game;
use App\Models\KillerCharacter;
use App\Models\SurvivorCharacter;

/**
 * Prépare la mise en place d'une partie à partir du catalogue.
 *
 * Tant que le contenu du jeu n'est pas saisi (étape 6), des cartes génériques
 * remplacent les decks vides : la partie reste jouable de bout en bout, avec toutes les règles.
 */
final class GameSetupBuilder
{
    public const DEFAULT_KILLER_STRENGTH = 5;

    /** Cartes génériques du Tueur : code => [effet, vitesse, coût, paramètres, exemplaires, nom]. */
    private const GENERIC_SKILLS = [
        'skill.generic.haste' => [KillerEffect::HASTE, 'fast', 0, [], 3, 'Hâte'],
        'skill.generic.barricade' => [KillerEffect::BARRICADE, 'fast', 0, [], 2, 'Barricade'],
        'skill.generic.dread' => [KillerEffect::DREAD, 'slow', 1, [], 3, 'Effroi'],
        'skill.generic.ferocity' => [KillerEffect::FEROCITY, 'attack', 1, ['strength' => 2], 2, 'Férocité'],
        'skill.generic.shadow' => [KillerEffect::SHADOW, 'special', 1, ['steps' => 3], 2, 'Ombre'],
    ];

    /** Objets génériques de fouille : code => [effet, bruyant, permanent, paramètres, exemplaires, nom]. */
    private const GENERIC_SEARCH = [
        'item.generic.lantern' => [ItemEffect::LIGHT, false, true, [], 1, 'Lanterne'],
        'item.generic.bandage' => [ItemEffect::BANDAGE, false, false, [], 2, 'Bandage'],
        'item.generic.snare' => [ItemEffect::TRAP, true, false, [], 1, 'Collet'],
        'item.generic.firecracker' => [ItemEffect::FIRECRACKER, true, false, [], 2, 'Pétard'],
        'item.generic.poker' => [ItemEffect::DEFENSE, false, false, ['bonus' => 2], 2, 'Tisonnier'],
        'item.generic.tea' => [ItemEffect::CALM, false, false, [], 1, 'Tisane'],
        'item.generic.junk' => [null, true, false, [], 4, 'Bric-à-brac'],
    ];

    /** Cartes génériques de découverte. */
    private const GENERIC_DISCOVER = [
        'discover.generic.map' => [ItemEffect::SECRET_MAP, false, true, [], 1, 'Plan du passage'],
        'discover.generic.toolkit' => [ItemEffect::TOOLKIT, false, true, [], 1, 'Caisse à outils'],
        'discover.generic.bandage' => [ItemEffect::BANDAGE, false, false, [], 2, 'Bandage'],
        'discover.generic.tea' => [ItemEffect::CALM, false, false, [], 2, 'Tisane'],
        'discover.generic.poker' => [ItemEffect::DEFENSE, false, false, ['bonus' => 1], 2, 'Canne ferrée'],
        'discover.generic.nothing' => [null, false, false, [], 10, "Rien d'utile"],
    ];

    /** Clés dans le deck de découverte (le reste est dans la fouille). */
    private const DISCOVER_KEYS = 2;

    /**
     * @param  array<string, string|null>  $survivorCharacters  S1/S2/S3 => code de personnage
     * @return array<string, mixed>
     */
    public static function for(Game $game, array $survivorCharacters = []): array
    {
        $killer = $game->killerCharacter;
        $keys = $game->gameConfig()->keysToEscape;
        [$survivors, $startingItems] = self::survivors($survivorCharacters);
        [$deck, $cards, $locked] = self::killerDeck($killer);

        $discover = self::deck('discover', self::GENERIC_DISCOVER, keysFallback: min(self::DISCOVER_KEYS, $keys), keyPrefix: 'discover.generic.key');
        $discoverKeys = count(array_filter($discover, fn ($c) => $c['effect'] === ItemEffect::KEY));
        $search = self::deck('search', self::GENERIC_SEARCH, keysFallback: max(0, $keys - $discoverKeys), keyPrefix: 'item.generic.key');

        return [
            'survivors' => $survivors,
            'starting_items' => $startingItems,
            'killer' => [
                'strength' => $killer?->base_strength ?? self::DEFAULT_KILLER_STRENGTH,
                'deck' => $deck,
                'cards' => $cards,
                'locked' => $locked,
            ],
            'search_deck' => $search,
            'discover_deck' => $discover,
        ];
    }

    /** @return array{0: array<string, array{character: string|null, ability: string|null}>, 1: array<string, list<array<string, mixed>>>} */
    private static function survivors(array $chosen): array
    {
        $characters = SurvivorCharacter::query()->where('active', true)->orderBy('id')->get()->keyBy('code');
        $codes = $characters->keys()->all();
        $survivors = [];
        $items = [];

        foreach (Game::SURVIVOR_SLOTS as $i => $slot) {
            $code = $chosen[$slot] ?? $codes[$i] ?? null;
            $character = $code ? $characters->get($code) : null;
            $survivors[$slot] = ['character' => $code, 'ability' => $character?->ability_code];

            $start = $character?->starting_items ?? [];
            if ($start !== []) {
                $items[$slot] = Card::query()->whereIn('code', $start)->get()->map(fn (Card $c) => self::itemCard($c))->all();
            }
        }

        return [$survivors, $items];
    }

    /** @return array{0: list<string>, 1: array<string, array<string, mixed>>, 2: array<int, list<string>>} */
    private static function killerDeck(?KillerCharacter $killer): array
    {
        $deck = [];
        $cards = [];

        $locked = [];

        if ($killer) {
            foreach ($killer->cards()->where('active', true)->where('deck', 'skill')->get() as $card) {
                $copies = array_fill(0, max(1, $card->copies), $card->code);
                // Cartes de niveau 2+ : rangées à part, ajoutées au deck quand le Tueur atteint ce niveau.
                if (($card->unlock_level ?? 1) > 1) {
                    $locked[$card->unlock_level] = [...($locked[$card->unlock_level] ?? []), ...$copies];
                } else {
                    array_push($deck, ...$copies);
                }
                $cards[$card->code] = ['name' => $card->name, 'effect' => $card->effect_code, 'speed' => $card->speed, 'cost' => $card->cost, 'params' => $card->params ?? []];
            }
        }

        if ($deck === []) {
            $locked = [];
            foreach (self::GENERIC_SKILLS as $code => [$effect, $speed, $cost, $params, $copies, $name]) {
                array_push($deck, ...array_fill(0, $copies, $code));
                $cards[$code] = ['name' => $name, 'effect' => $effect, 'speed' => $speed, 'cost' => $cost, 'params' => $params];
            }
        }

        return [$deck, $cards, $locked];
    }

    /**
     * Deck d'objets depuis le catalogue ; complété par les clés manquantes et, s'il est vide, par le contenu générique.
     *
     * @param  array<string, array{0: string|null, 1: bool, 2: bool, 3: array<string, mixed>, 4: int, 5: string}>  $generic
     * @return list<array<string, mixed>>
     */
    private static function deck(string $name, array $generic, int $keysFallback, string $keyPrefix): array
    {
        $deck = [];

        foreach (Card::query()->where('active', true)->where('deck', $name)->get() as $card) {
            for ($i = 0; $i < max(1, $card->copies); $i++) {
                $deck[] = self::itemCard($card);
            }
        }

        $keys = count(array_filter($deck, fn ($c) => $c['effect'] === ItemEffect::KEY));
        for ($i = $keys + 1; $i <= $keysFallback; $i++) {
            $deck[] = ['code' => "{$keyPrefix}.{$i}", 'name' => 'Clé', 'effect' => ItemEffect::KEY, 'noisy' => false, 'permanent' => false, 'params' => []];
        }

        if (count($deck) <= $keysFallback) {
            foreach ($generic as $code => [$effect, $noisy, $permanent, $params, $copies, $name]) {
                for ($i = 0; $i < $copies; $i++) {
                    $deck[] = ['code' => $code, 'name' => $name, 'effect' => $effect, 'noisy' => $noisy, 'permanent' => $permanent, 'params' => $params];
                }
            }
        }

        return $deck;
    }

    /** @return array<string, mixed> */
    private static function itemCard(Card $card): array
    {
        return [
            'code' => $card->code,
            'name' => $card->name,
            'effect' => $card->effect_code,
            'noisy' => $card->noisy,
            'permanent' => $card->permanent,
            'params' => $card->params ?? [],
        ];
    }
}
