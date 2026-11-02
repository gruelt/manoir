<?php

namespace App\Game;

/**
 * Enchaînements automatiques : fin de tour, nouvelle manche, pioche, montée de niveau,
 * peur, furtivité, sauvetage et conditions de victoire.
 */
final class TurnFlow
{
    // ------------------------------------------------------------------ Survivants

    /** Fin des actions des Survivants : découverte (ou défaite si la pioche est vide). */
    public static function startDiscover(TurnContext $ctx): void
    {
        $s = $ctx->state;

        if ($s->discoverDeck === []) {
            if ($s->rescue === null) {
                self::finish($ctx, Actor::KILLER, 'discover_deck_empty');

                return;
            }

            // Secours en route : on saute simplement la découverte.
            self::endSurvivorTurn($ctx);

            return;
        }

        $s->phase = Phase::SurvivorsDiscover;
    }

    /** Annonce des bruits, puis tour du Tueur. */
    public static function endSurvivorTurn(TurnContext $ctx): void
    {
        $s = $ctx->state;

        // Un pétard dans le lieu du Tueur couvre tous les vrais bruits.
        $covered = in_array($s->killer['location'], $s->firecrackers, true);
        $announced = $covered ? [$s->killer['location']] : array_values(array_unique([...$s->noise, ...$s->firecrackers]));
        sort($announced);
        $s->noise = $announced;
        $s->firecrackers = [];

        // Annonce honnête calculée par le serveur : lieux seulement, jamais qui a fait le bruit.
        $ctx->emit('noise.announced', GameEvent::PUBLIC, ['locations' => $announced]);

        self::startKillerTurn($ctx);
    }

    /** Début de manche des Survivants : sauvetage, remise à zéro, victoire. */
    public static function startSurvivorTurn(TurnContext $ctx): void
    {
        $s = $ctx->state;
        $s->round++;
        $s->noise = [];
        $s->revealed = [];
        $s->encounter = null;
        $s->repairedThisRound = false;
        $s->killer['actionsLeft'] = 0;
        $s->killer['attackBonus'] = 0;

        foreach ($s->survivors as $id => $survivor) {
            $s->survivors[$id]['acted'] = $survivor['health'] <= 0;
        }

        $s->phase = Phase::SurvivorsActions;
        $ctx->emit('turn.started', GameEvent::PUBLIC, ['side' => Actor::SURVIVORS, 'round' => $s->round]);

        if ($s->rescue !== null) {
            $s->rescue--;
            $ctx->emit('rescue.approaching', GameEvent::PUBLIC, ['rounds_left' => $s->rescue]);

            if ($s->rescue <= 0) {
                self::finish($ctx, Actor::SURVIVORS, 'rescued');

                return;
            }
        }

        self::checkEscape($ctx);
    }

    /** Fuite : toutes les clés à la sortie principale, ou la carte secrète à la sortie cachée. */
    public static function checkEscape(TurnContext $ctx): void
    {
        $s = $ctx->state;
        $alive = $s->aliveSurvivors();

        if ($alive === []) {
            return;
        }

        $main = $ctx->board->codesWhere(fn ($l) => $l['exit'] === 'main')[0] ?? null;
        $hidden = $ctx->board->codesWhere(fn ($l) => $l['exit'] === 'hidden')[0] ?? null;

        if ($s->keys >= $ctx->config->keysToEscape && $main !== null && count($s->survivorsAt($main)) === count($alive)) {
            self::finish($ctx, Actor::SURVIVORS, 'escaped_main_exit');

            return;
        }

        if ($s->secretMap && $hidden !== null && count($s->survivorsAt($hidden)) === count($alive)) {
            self::finish($ctx, Actor::SURVIVORS, 'escaped_hidden_exit');
        }
    }

    // ------------------------------------------------------------------ Tueur

    /** Début du tour du Tueur : réapparition après une furtivité, avec fouille gratuite. */
    public static function startKillerTurn(TurnContext $ctx): void
    {
        $s = $ctx->state;
        $s->phase = Phase::KillerActions;
        $s->revealed = [];
        $s->killer['actionsLeft'] = $ctx->config->killerActions;
        $s->killer['specialUsed'] = false;
        $s->killer['slowUsed'] = false;
        $s->killer['encounterThisTurn'] = false;
        $s->killer['attackBonus'] = 0;
        $ctx->emit('turn.started', GameEvent::PUBLIC, ['side' => Actor::KILLER, 'round' => $s->round]);

        if ($s->killer['stealth']) {
            $s->killer['stealth'] = false;
            $ctx->emit('killer.reappeared', GameEvent::PUBLIC, ['location' => $s->killer['location']]);
            self::killerSearch($ctx, free: true);
        }
    }

    /**
     * Fouille du lieu du Tueur. Le serveur répond honnêtement à la place des Survivants.
     * Une rencontre commence par l'étape d'attaque (carte d'attaque éventuelle).
     */
    public static function killerSearch(TurnContext $ctx, bool $free = false): void
    {
        $s = $ctx->state;
        $location = $s->killer['location'];
        $found = $s->survivorsAt($location);

        $ctx->emit('killer.searched', GameEvent::PUBLIC, ['location' => $location, 'found' => $found, 'free' => $free]);

        if ($found === []) {
            return;
        }

        foreach ($found as $id) {
            $s->revealed[$id] = $location;
        }

        $s->killer['encounterThisTurn'] = true;
        $s->encounter = ['location' => $location, 'remaining' => $found, 'defender' => null, 'escaping' => []];
        $s->phase = Phase::EncounterAttack;
        $ctx->emit('encounter.started', GameEvent::PUBLIC, ['location' => $location, 'survivors' => $found]);
    }

    /** Fin du tour du Tueur : pioche, puis nouvelle manche. */
    public static function endKillerTurn(TurnContext $ctx): void
    {
        self::drawKillerCards($ctx, $ctx->config->killerDraw);
        self::startSurvivorTurn($ctx);
    }

    // ------------------------------------------------------------------ peur

    /**
     * Ajoute de la peur. Au-delà du maximum, le jeton n'est pas posé : le Survivant
     * crie (bruit dans son lieu) et sa position est révélée au Tueur.
     */
    public static function addFear(TurnContext $ctx, string $id, int $amount = 1): void
    {
        $s = $ctx->state;

        for ($i = 0; $i < $amount; $i++) {
            if ($s->survivors[$id]['fear'] < $ctx->config->maxFear) {
                $s->survivors[$id]['fear']++;
                $ctx->emit('survivor.frightened', GameEvent::SURVIVORS, ['survivor' => $id, 'fear' => $s->survivors[$id]['fear']]);
                $ctx->emit('fear.added', GameEvent::PUBLIC, ['survivor' => $id, 'fear' => $s->survivors[$id]['fear']]);

                continue;
            }

            $location = $s->survivors[$id]['location'];
            $s->addNoise($location);
            $s->revealed[$id] = $location;
            $ctx->emit('survivor.panicked', GameEvent::PUBLIC, ['survivor' => $id, 'at' => $location]);

            return;
        }
    }

    // ------------------------------------------------------------------ cartes du Tueur

    /** Pioche du Tueur, avec limite de main. Un deck vide fait monter le Tueur de niveau. */
    public static function drawKillerCards(TurnContext $ctx, int $count): void
    {
        $k = &$ctx->state->killer;

        for ($i = 0; $i < $count; $i++) {
            $card = self::takeTopCard($ctx);

            if ($card === null) {
                break; // ni deck ni défausse : rien à piocher
            }

            $k['hand'][] = $card;
        }

        while (count($k['hand']) > $ctx->config->handLimit) {
            $k['discard'][] = array_pop($k['hand']);
        }

        $ctx->emit('killer.drew', GameEvent::KILLER, ['hand' => $k['hand']]);
        $ctx->emit('killer.hand_size', GameEvent::PUBLIC, ['size' => count($k['hand'])]);
    }

    /**
     * Défausse imposée (repoussé en rencontre, coût d'une carte). Les cartes choisies d'abord,
     * puis les premières de la main.
     *
     * @param  list<string>  $preferred
     */
    public static function discardKillerCards(TurnContext $ctx, int $count, array $preferred = []): void
    {
        $k = &$ctx->state->killer;

        for ($i = 0; $i < $count && $k['hand'] !== []; $i++) {
            $pick = array_shift($preferred);
            $index = $pick !== null ? array_search($pick, $k['hand'], true) : false;
            $index = $index === false ? 0 : $index;
            $k['discard'][] = $k['hand'][$index];
            array_splice($k['hand'], $index, 1);
        }

        $ctx->emit('killer.hand_size', GameEvent::PUBLIC, ['size' => count($k['hand'])]);
    }

    private static function takeTopCard(TurnContext $ctx): ?string
    {
        $k = &$ctx->state->killer;

        if ($k['deck'] === []) {
            if ($k['discard'] === []) {
                return null;
            }

            // Deck épuisé : la défausse est remélangée et le Tueur monte de niveau (règle maison : force +1).
            // Les cartes débloquées à ce niveau rejoignent le nouveau deck.
            $k['level']++;
            $unlocked = $k['locked'][$k['level']] ?? $k['locked'][(string) $k['level']] ?? [];
            unset($k['locked'][$k['level']], $k['locked'][(string) $k['level']]);
            $k['deck'] = $ctx->shuffle([...$k['discard'], ...$unlocked]);
            $k['discard'] = [];
            if ($unlocked !== []) {
                $ctx->emit('killer.unlocked', GameEvent::PUBLIC, ['level' => $k['level'], 'count' => count($unlocked)]);
            }
            $k['strength'] = min($k['strength'] + 1, $ctx->config->maxStrength);
            $ctx->emit('killer.level_up', GameEvent::PUBLIC, ['level' => $k['level'], 'strength' => $k['strength']]);
        }

        return array_shift($k['deck']);
    }

    // ------------------------------------------------------------------ fin

    public static function finish(TurnContext $ctx, string $winner, string $reason): void
    {
        $ctx->state->winner = $winner;
        $ctx->state->winReason = $reason;
        $ctx->state->phase = Phase::Finished;
        $ctx->state->encounter = null;
        $ctx->state->discovering = null;
        $ctx->emit('game.finished', GameEvent::PUBLIC, ['winner' => $winner, 'reason' => $reason]);
    }
}
