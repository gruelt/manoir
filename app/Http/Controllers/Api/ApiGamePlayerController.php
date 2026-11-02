<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GamePlayerRequest;
use App\Http\Resources\GamePlayerResource;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Services\GameService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ApiGamePlayerController extends Controller
{
    public function __construct(private readonly GameService $games) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', GamePlayer::class);

        return GamePlayerResource::collection(
            GamePlayer::query()->with('user', 'game')
                ->when($request->integer('game_id'), fn ($q, int $id) => $q->where('game_id', $id))
                ->latest('id')->paginate(50),
        );
    }

    /** Rejoindre avec le code d'invitation. */
    public function store(GamePlayerRequest $request): GamePlayerResource
    {
        $this->authorize('create', GamePlayer::class);

        $game = Game::query()->where('join_code', $request->validated('join_code'))->firstOrFail();

        return GamePlayerResource::make($this->games->join($game, $request->user())->load('user', 'game'));
    }

    public function show(GamePlayer $gamePlayer): GamePlayerResource
    {
        $this->authorize('view', $gamePlayer);

        return GamePlayerResource::make($gamePlayer->load('user', 'game'));
    }

    /** Camp, Survivants contrôlés, prêt. */
    public function update(GamePlayerRequest $request, GamePlayer $gamePlayer): GamePlayerResource
    {
        $this->authorize('update', $gamePlayer);

        $player = $this->games->choose(
            $gamePlayer,
            $request->has('side') ? $request->validated('side') : $gamePlayer->side,
            $request->validated('survivor_slots', $gamePlayer->survivor_slots ?? []),
            $request->has('ready') ? $request->boolean('ready') : null,
            $request->has('characters') ? $request->validated('characters') : null,
            $request->has('killer_character_id') ? $request->validated('killer_character_id') : false,
        );

        return GamePlayerResource::make($player->load('user'));
    }

    public function destroy(GamePlayer $gamePlayer): Response
    {
        $this->authorize('delete', $gamePlayer);

        $this->games->leave($gamePlayer);

        return response()->noContent();
    }
}
