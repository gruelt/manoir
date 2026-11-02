<?php

namespace App\Services;

use App\Events\GameStateUpdated;
use App\Events\LobbyUpdated;
use App\Exceptions\StaleGameVersion;
use App\Game\Actor;
use App\Game\Board\Board;
use App\Game\GameEngine;
use App\Game\GameState;
use App\Game\IllegalAction;
use App\Game\Phase;
use App\Game\Projection\Projector;
use App\Game\Result;
use App\Jobs\ExpireTurn;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\GamePlayer;
use App\Models\Map;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cycle de vie d'une partie autour du moteur de règles :
 * lobby → démarrage → commandes (verrou + version) → fin, avec diffusion par camp.
 */
final class GameService
{
    /** @var array<int, Board> plateaux déjà chargés pendant la requête */
    private array $boards = [];

    // ------------------------------------------------------------------ lobby

    public function create(User $host, Map $map, string $name, ?int $timer = null, ?int $killerCharacterId = null): Game
    {
        return DB::transaction(function () use ($host, $map, $name, $timer, $killerCharacterId) {
            $game = Game::query()->create([
                'name' => $name,
                'join_code' => $this->newJoinCode(),
                'status' => Game::LOBBY,
                'map_id' => $map->id,
                'killer_character_id' => $killerCharacterId,
                'host_user_id' => $host->id,
                'seed' => Str::random(32),
                'turn_timer_seconds' => $timer,
            ]);

            $this->addPlayer($game, $host);
            $this->grant($host, Role::GAME_MANAGE, $game);

            return $game;
        });
    }

    public function join(Game $game, User $user): GamePlayer
    {
        if ($game->status !== Game::LOBBY) {
            throw new IllegalAction('game_started', 'La partie a déjà commencé.');
        }

        $player = $game->players()->where('user_id', $user->id)->first();

        if ($player === null) {
            if ($game->players()->count() >= 4) {
                throw new IllegalAction('game_full', 'La partie est complète (4 joueurs).');
            }

            $player = DB::transaction(fn () => $this->addPlayer($game, $user));
            $this->broadcastLobby($game);
        }

        return $player;
    }

    /**
     * Choix du camp et, côté Survivants, des personnages contrôlés.
     *
     * @param  list<string>  $slots
     */
    public function choose(GamePlayer $player, ?string $side, array $slots, ?bool $ready = null, ?array $characters = null, int|false|null $killerCharacterId = false): GamePlayer
    {
        $game = $player->game;

        if ($game->status !== Game::LOBBY) {
            throw new IllegalAction('game_started', 'La partie a déjà commencé.');
        }

        $slots = array_values(array_intersect(Game::SURVIVOR_SLOTS, $slots));

        if ($side === Actor::KILLER) {
            $taken = $game->players()->where('side', Actor::KILLER)->whereKeyNot($player->id)->exists();
            if ($taken) {
                throw new IllegalAction('killer_taken', 'Un autre joueur incarne déjà le Tueur.');
            }
            $slots = [];
        }

        if ($side === Actor::SURVIVORS) {
            $others = $game->players()->where('side', Actor::SURVIVORS)->whereKeyNot($player->id)->pluck('survivor_slots')->flatten()->all();
            if (array_intersect($slots, $others) !== []) {
                throw new IllegalAction('slot_taken', 'Un de ces Survivants est déjà pris.');
            }
        }

        // Personnages des Survivants : un par emplacement contrôlé, jamais deux fois le même dans la partie.
        $mine = $side === Actor::SURVIVORS
            ? array_intersect_key(array_filter($characters ?? $player->characters ?? []), array_flip($slots))
            : [];
        if ($mine !== []) {
            if (count($mine) !== count(array_unique($mine))) {
                throw new IllegalAction('character_taken', 'Chaque Survivant doit être un personnage différent.');
            }
            $othersCharacters = $game->players()->whereKeyNot($player->id)->pluck('characters')->filter()->flatMap(fn ($c) => array_values($c))->all();
            if (array_intersect($mine, $othersCharacters) !== []) {
                throw new IllegalAction('character_taken', 'Ce personnage est déjà pris par un autre joueur.');
            }
        }

        // Le joueur Tueur choisit son Tueur.
        if ($killerCharacterId !== false && $side === Actor::KILLER) {
            $game->update(['killer_character_id' => $killerCharacterId]);
        }

        $player->update([
            'side' => $side,
            'survivor_slots' => $side === Actor::SURVIVORS ? $slots : null,
            'characters' => $mine ?: null,
            // Changer de camp annule le « prêt ».
            'ready' => $ready ?? ($player->side === $side && $player->ready),
        ]);

        $this->broadcastLobby($game);

        return $player;
    }

    public function leave(GamePlayer $player): void
    {
        $game = $player->game;

        if ($game->status !== Game::LOBBY) {
            throw new IllegalAction('game_started', 'Impossible de quitter une partie en cours : elle attend ton retour.');
        }

        DB::transaction(function () use ($player, $game) {
            RoleUser::query()->where('user_id', $player->user_id)->where('game_id', $game->id)
                ->whereHas('role', fn ($q) => $q->whereIn('name', [Role::GAME_VIEW, Role::GAME_PLAY]))
                ->delete();
            $player->delete();
        });

        $this->broadcastLobby($game);
    }

    /** @return list<string> raisons pour lesquelles la partie ne peut pas démarrer */
    public function startProblems(Game $game): array
    {
        $players = $game->players()->get();
        $problems = [];

        if ($players->where('side', Actor::KILLER)->count() !== 1) {
            $problems[] = 'Il faut exactement un joueur Tueur.';
        }

        $slots = $players->where('side', Actor::SURVIVORS)->pluck('survivor_slots')->flatten()->filter()->all();
        sort($slots);
        if ($slots !== Game::SURVIVOR_SLOTS) {
            $problems[] = 'Les trois Survivants (S1, S2, S3) doivent chacun avoir un joueur.';
        }

        if ($players->contains(fn (GamePlayer $p) => $p->side === null)) {
            $problems[] = 'Chaque joueur doit choisir un camp.';
        }

        if ($players->contains(fn (GamePlayer $p) => ! $p->ready && $p->user_id !== $game->host_user_id)) {
            $problems[] = 'Tous les joueurs doivent être prêts.';
        }

        if (! $game->map->active) {
            $problems[] = 'Le plateau choisi n\'est pas actif.';
        }

        return $problems;
    }

    public function start(Game $game): Game
    {
        if ($game->status !== Game::LOBBY) {
            throw new IllegalAction('game_started', 'La partie a déjà commencé.');
        }

        if ($problems = $this->startProblems($game)) {
            throw new IllegalAction('cannot_start', implode(' ', $problems));
        }

        DB::transaction(function () use ($game) {
            $engine = $this->engine($game);
            $characters = $game->players()->get()->pluck('characters')->filter()->reduce(fn ($all, $c) => [...$all, ...$c], []);
            $state = $engine->start(GameSetupBuilder::for($game->fresh('killerCharacter'), $characters));

            $game->update([
                'status' => Game::PLAYING,
                'state' => $state->toArray(),
                'config' => $engine->config()->toArray(),
                'version' => 1,
                'started_at' => now(),
            ]);
            $this->scheduleDeadline($game);

            GameEvent::query()->create([
                'game_id' => $game->id, 'sequence' => 0, 'version' => 1, 'type' => 'game.started',
                'visibility' => 'public', 'actor_user_id' => $game->host_user_id, 'payload' => ['round' => 1],
            ]);
        });

        $this->broadcastLobby($game);
        $this->broadcastState($game, []);

        return $game;
    }

    // ------------------------------------------------------------------ jeu

    /**
     * Applique une commande d'un joueur. Verrou sur la ligne games + contrôle de version.
     *
     * @param  array<string, mixed>  $input
     */
    public function act(Game $game, User $user, array $input, int $expectedVersion): Game
    {
        [$game, $result] = DB::transaction(function () use ($game, $user, $input, $expectedVersion) {
            /** @var Game $locked */
            $locked = Game::query()->whereKey($game->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Game::PLAYING) {
                throw new IllegalAction('not_playing', 'La partie n\'est pas en cours.');
            }

            if ($locked->version !== $expectedVersion) {
                throw new StaleGameVersion($locked->version);
            }

            $actor = $locked->players()->where('user_id', $user->id)->first()?->actor()
                ?? throw new IllegalAction('not_a_player', 'Tu ne joues pas dans cette partie.');

            $result = $this->engine($locked)->handle($locked->gameState(), $input, $actor);
            $this->persist($locked, $result, $user->id);

            return [$locked, $result];
        });

        $this->broadcastState($game, $result->events);

        return $game;
    }

    /**
     * Minuteur écoulé : le serveur joue les choix par défaut de la phase en cours.
     * Ne fait rien si la partie a avancé depuis (version différente) ou si l'échéance n'est pas atteinte.
     */
    public function expire(Game $game, int $version): bool
    {
        $outcome = DB::transaction(function () use ($game, $version) {
            $locked = Game::query()->whereKey($game->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== Game::PLAYING || $locked->version !== $version
                || ! $locked->turn_deadline_at || $locked->turn_deadline_at->isFuture()) {
                return null;
            }

            $engine = $this->engine($locked);
            $state = $locked->gameState();
            $events = [];
            $phase = $state->phase;

            // Rejoue les choix par défaut jusqu'à changer de phase (ou finir).
            for ($guard = 0; $guard < 20 && $state->phase === $phase && ! $state->isOver(); $guard++) {
                [$input, $actor] = $this->defaultCommand($state);
                $result = $engine->handle($state, $input, $actor);
                $state = $result->state;
                $events = [...$events, ...$result->events];
            }

            $this->persist($locked, new Result($state, $events), null, timedOut: true);

            return [$locked, $events];
        });

        if ($outcome === null) {
            return false;
        }

        $this->broadcastState($outcome[0], $outcome[1]);

        return true;
    }

    /**
     * Commande par défaut de la phase (règles maison du minuteur, voir le dossier d'architecture).
     *
     * @return array{0: array<string, mixed>, 1: Actor}
     */
    public function defaultCommand(GameState $state): array
    {
        $survivors = Actor::survivors(Game::SURVIVOR_SLOTS);

        return match ($state->phase) {
            Phase::SurvivorsActions => ($waiting = array_values(array_filter($state->aliveSurvivors(), fn ($id) => ! $state->survivors[$id]['acted'])))
                ? [['type' => 'survivor.pass', 'survivor' => $waiting[0]], $survivors]
                : [['type' => 'survivors.end_turn'], $survivors],
            Phase::SurvivorsDiscover => $state->discovering === null
                ? [['type' => 'survivors.discover', 'survivor' => $state->aliveSurvivors()[0]], $survivors]
                : [['type' => 'survivors.discover', 'keep' => 0], $survivors],
            Phase::KillerActions => [['type' => 'killer.end_turn'], Actor::killer()],
            Phase::EncounterAttack => [['type' => 'encounter.attack'], Actor::killer()],
            Phase::EncounterDefender => [['type' => 'encounter.choose_defender', 'survivor' => $state->encounter['remaining'][0]], $survivors],
            Phase::EncounterRoll => [['type' => 'encounter.roll'], $survivors],
            Phase::EncounterEscape => [['type' => 'encounter.escape', 'survivor' => $state->encounter['escaping'][0]], $survivors],
            Phase::Finished => throw new IllegalAction('game_over', 'La partie est terminée.'),
        };
    }

    /**
     * Projection + actions disponibles pour un joueur (endpoint /state et diffusion).
     *
     * @return array<string, mixed>
     */
    public function viewFor(Game $game, ?GamePlayer $player): array
    {
        $state = $game->gameState();
        $side = $player?->side ?? Actor::SURVIVORS;

        return [
            'version' => $game->version,
            'status' => $game->status,
            'deadline' => $game->turn_deadline_at?->toIso8601String(),
            'side' => $player?->side,
            'slots' => $player?->survivor_slots ?? [],
            'view' => $state ? Projector::for($side, $state) : null,
            'actions' => $state && $player?->actor() ? $this->engine($game)->availableActions($state, $player->actor()) : [],
        ];
    }

    public function engine(Game $game): GameEngine
    {
        $board = $this->boards[$game->map_id] ??= MapLayoutWriter::boardFromMap($game->map);

        return new GameEngine($board, $game->seed, $game->gameConfig());
    }

    // ------------------------------------------------------------------ interne

    private function persist(Game $game, Result $result, ?int $actorUserId, bool $timedOut = false): void
    {
        $before = $game->gameState();
        $state = $result->state;
        $version = $game->version + 1;

        $game->fill([
            'state' => $state->toArray(),
            'version' => $version,
        ]);

        if ($state->isOver()) {
            $game->fill([
                'status' => Game::FINISHED,
                'winner_side' => $state->winner,
                'win_reason' => $state->winReason,
                'finished_at' => now(),
                'turn_deadline_at' => null,
            ]);
        }

        $game->save();

        // Le minuteur repart à chaque changement de phase ou de manche.
        if (! $state->isOver() && ($timedOut || $before?->phase !== $state->phase || $before?->round !== $state->round)) {
            $this->scheduleDeadline($game);
        }

        foreach ($result->events as $event) {
            GameEvent::query()->create([
                'game_id' => $game->id,
                'sequence' => $event->payload['seq'],
                'version' => $version,
                'type' => $event->type,
                'visibility' => $event->visibility,
                'actor_user_id' => $actorUserId,
                'payload' => $event->payload,
            ]);
        }
    }

    private function scheduleDeadline(Game $game): void
    {
        if (! $game->turn_timer_seconds) {
            return;
        }

        $game->update(['turn_deadline_at' => now()->addSeconds($game->turn_timer_seconds)]);

        ExpireTurn::dispatch($game->id, $game->version)
            ->delay($game->turn_deadline_at)
            ->afterCommit();
    }

    /** @param list<\App\Game\GameEvent> $events */
    private function broadcastState(Game $game, array $events): void
    {
        $state = $game->gameState();
        if ($state === null) {
            return;
        }

        $engine = $this->engine($game);

        foreach ([Actor::KILLER, Actor::SURVIVORS] as $side) {
            $actor = $side === Actor::KILLER ? Actor::killer() : Actor::survivors(Game::SURVIVOR_SLOTS);

            broadcast(new GameStateUpdated(
                $game,
                $side,
                Projector::for($side, $state),
                array_values(array_filter($events, fn ($e) => $e->visibleTo($side))),
                // Toutes les actions du camp : chaque client garde celles de ses personnages.
                $engine->availableActions($state, $actor),
            ));
        }
    }

    private function broadcastLobby(Game $game): void
    {
        broadcast(new LobbyUpdated($game->fresh()));
    }

    private function addPlayer(Game $game, User $user): GamePlayer
    {
        $player = $game->players()->create(['user_id' => $user->id, 'ready' => false]);
        $this->grant($user, Role::GAME_VIEW, $game);
        $this->grant($user, Role::GAME_PLAY, $game);

        return $player;
    }

    private function grant(User $user, string $role, Game $game): void
    {
        RoleUser::query()->firstOrCreate([
            'user_id' => $user->id,
            'role_id' => Role::query()->where('name', $role)->value('id'),
            'game_id' => $game->id,
        ]);
    }

    private function newJoinCode(): string
    {
        do {
            // Sans caractères ambigus (0/O, 1/I).
            $code = collect(range(1, 6))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
        } while (Game::query()->where('join_code', $code)->exists());

        return $code;
    }
}
