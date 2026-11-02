<?php

namespace App\Http\Controllers;

use App\Http\Requests\GameRequest;
use App\Http\Resources\GameLobbyResource;
use App\Http\Resources\GamePlayViewResource;
use App\Http\Resources\GameResource;
use App\Models\Game;
use App\Models\KillerCharacter;
use App\Models\Map;
use App\Models\SurvivorCharacter;
use App\Services\GameService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pages joueur (hors administration) : mes parties, créer, lobby, plateau.
 * Les actions de jeu passent par l'API (ApiGameActionController).
 */
class PlayController extends Controller
{
    public function index(Request $request): Response
    {
        $games = Game::query()
            ->whereHas('players', fn ($q) => $q->where('user_id', $request->user()->id))
            ->with('map')
            ->withCount('players')
            ->latest('id')
            ->limit(30)
            ->get();

        return Inertia::render('play/Index', [
            'games' => GameResource::collection($games)->resolve(),
            'maps' => Map::query()->where('active', true)->orderBy('name')->get(['id', 'name']),
            'killers' => KillerCharacter::query()->where('active', true)->orderBy('name')->get(['id', 'name']),
            'timers' => Game::TIMER_CHOICES,
        ]);
    }

    /** Règles du jeu, avec les personnages du catalogue. */
    public function rules(): Response
    {
        return Inertia::render('play/Rules', [
            'survivors' => SurvivorCharacter::query()->where('active', true)->orderBy('name')->get(['code', 'name', 'ability_description']),
            'killers' => KillerCharacter::query()->where('active', true)->orderBy('base_strength', 'desc')->get(['code', 'name', 'description', 'base_strength']),
        ]);
    }

    public function store(GameRequest $request, GameService $games): RedirectResponse
    {
        $this->authorize('create', Game::class);

        $game = $games->create(
            $request->user(),
            Map::query()->findOrFail($request->validated('map_id')),
            $request->validated('name'),
            $request->validated('turn_timer_seconds'),
            $request->validated('killer_character_id'),
        );

        return to_route('play.show', $game);
    }

    public function show(Request $request, Game $game, GameService $games): Response
    {
        $this->authorize('view', $game);

        $game->load('players.user', 'map');
        $player = $game->playerFor($request->user());
        $board = $game->map->load('locations', 'links');
        $codeById = $board->locations->pluck('code', 'id');

        return Inertia::render('play/Game', [
            'game' => GameLobbyResource::make($game)->resolve(),
            'me' => ['user_id' => $request->user()->id, 'player_id' => $player?->id, 'host' => $game->host_user_id === $request->user()->id],
            'play' => $game->status === Game::LOBBY ? null : GamePlayViewResource::make($game)->forPlayer($player)->resolve()['play'],
            'startProblems' => $game->status === Game::LOBBY ? $games->startProblems($game) : [],
            'characters' => [
                'survivors' => SurvivorCharacter::query()->where('active', true)->orderBy('name')
                    ->get(['code', 'name', 'description', 'ability_code', 'ability_description']),
                'killers' => KillerCharacter::query()->where('active', true)->orderBy('name')
                    ->get(['id', 'code', 'name', 'description', 'base_strength', 'levels']),
            ],
            'board' => [
                'width' => $board->width,
                'height' => $board->height,
                'locations' => $board->locations->map->only(['code', 'name', 'zone', 'is_item_location', 'is_radio', 'exit_type', 'x', 'y'])->values(),
                'links' => $board->links->map(fn ($k) => ['from' => $codeById[$k->from_location_id], 'to' => $codeById[$k->to_location_id], 'type' => $k->type])->values(),
            ],
            'urls' => [
                'state' => route('api.games.state', $game, absolute: false),
                'action' => route('api.games.actions.store', $game, absolute: false),
                'start' => route('api.games.start', $game, absolute: false),
                'player' => $player ? route('api.game-players.update', $player, absolute: false) : null,
                'events' => route('api.game-events.index', ['game_id' => $game->id], absolute: false),
            ],
        ]);
    }
}
