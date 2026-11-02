<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GameRequest;
use App\Http\Resources\GameLobbyResource;
use App\Http\Resources\GamePlayViewResource;
use App\Http\Resources\GameResource;
use App\Models\Game;
use App\Models\Map;
use App\Services\GameService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ApiGameController extends Controller
{
    public function __construct(private readonly GameService $games) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Game::class);

        return GameResource::collection(
            Game::query()->with('map')->withCount('players')
                ->when($request->string('status')->toString(), fn ($q, $s) => $q->where('status', $s))
                ->latest('id')->paginate(50),
        );
    }

    public function store(GameRequest $request): GameLobbyResource
    {
        $this->authorize('create', Game::class);

        $game = $this->games->create(
            $request->user(),
            Map::query()->findOrFail($request->validated('map_id')),
            $request->validated('name'),
            $request->validated('turn_timer_seconds'),
            $request->validated('killer_character_id'),
        );

        return GameLobbyResource::make($game->load('players.user', 'map'));
    }

    public function show(Game $game): GameLobbyResource
    {
        $this->authorize('view', $game);

        return GameLobbyResource::make($game->load('players.user', 'map'));
    }

    public function update(GameRequest $request, Game $game): GameResource
    {
        $this->authorize('update', $game);

        $data = $game->status === Game::LOBBY ? $request->validated() : $request->safe()->only(['name', 'description', 'active']);
        $game->update($data);

        return GameResource::make($game);
    }

    public function destroy(Game $game): Response
    {
        $this->authorize('delete', $game);

        $game->delete();

        return response()->noContent();
    }

    /** L'hôte lance la partie (moteur initialisé, minuteur armé, diffusion aux deux camps). */
    public function start(Game $game): GamePlayViewResource
    {
        $this->authorize('update', $game);

        $this->games->start($game->load('map', 'players'));

        return GamePlayViewResource::make($game->fresh())->forPlayer($game->playerFor(request()->user()));
    }

    /** Projection du camp de l'appelant + ses actions possibles (chargement, reconnexion, 409). */
    public function state(Request $request, Game $game): GamePlayViewResource
    {
        $this->authorize('view', $game);

        return GamePlayViewResource::make($game->load('players'))->forPlayer($game->playerFor($request->user()));
    }
}
