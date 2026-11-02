<?php

namespace App\Http\Controllers;

use App\Game\Actor;
use App\Game\IllegalAction;
use App\Http\Requests\GamePlayerRequest;
use App\Http\Resources\GamePlayerResource;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Services\GameService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Administration des participations (et « rejoindre par code » côté web). */
class GamePlayerController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', GamePlayer::class);

        $items = GamePlayer::query()
            ->with(['user', 'game'])
            ->when($request->integer('game_id'), fn ($q, int $id) => $q->where('game_id', $id))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/crud/Index', [
            'meta' => $this->meta(),
            'items' => GamePlayerResource::collection($items)->response()->getData(true),
            'filters' => ['search' => ''],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', GamePlayer::class);

        return Inertia::render('admin/crud/Form', [
            'meta' => [...$this->meta(), 'fields' => [['name' => 'join_code', 'label' => 'Code d\'invitation', 'type' => 'text', 'list' => false]]],
            'item' => null,
        ]);
    }

    /** Rejoindre une partie avec son code. */
    public function store(GamePlayerRequest $request, GameService $games): RedirectResponse
    {
        $this->authorize('create', GamePlayer::class);

        $game = Game::query()->where('join_code', $request->validated('join_code'))->firstOrFail();

        try {
            $games->join($game, $request->user());
        } catch (IllegalAction $e) {
            throw ValidationException::withMessages(['join_code' => $e->getMessage()]);
        }

        return redirect("/play/{$game->id}");
    }

    public function show(GamePlayer $gamePlayer): Response
    {
        $this->authorize('view', $gamePlayer);

        return Inertia::render('admin/crud/Show', [
            'meta' => $this->meta(),
            'item' => GamePlayerResource::make($gamePlayer->load('user', 'game'))->resolve(),
        ]);
    }

    public function edit(GamePlayer $gamePlayer): Response
    {
        $this->authorize('update', $gamePlayer);

        return Inertia::render('admin/crud/Form', ['meta' => $this->meta(), 'item' => GamePlayerResource::make($gamePlayer)->resolve()]);
    }

    public function update(GamePlayerRequest $request, GamePlayer $gamePlayer, GameService $games): RedirectResponse
    {
        $this->authorize('update', $gamePlayer);

        try {
            $games->choose(
                $gamePlayer,
                $request->validated('side', $gamePlayer->side),
                $request->validated('survivor_slots', $gamePlayer->survivor_slots ?? []),
                $request->has('ready') ? $request->boolean('ready') : null,
                $request->has('characters') ? $request->validated('characters') : null,
                $request->has('killer_character_id') ? $request->validated('killer_character_id') : false,
            );
        } catch (IllegalAction $e) {
            throw ValidationException::withMessages(['side' => $e->getMessage()]);
        }

        return to_route('game-players.show', $gamePlayer);
    }

    public function destroy(GamePlayer $gamePlayer, GameService $games): RedirectResponse
    {
        $this->authorize('delete', $gamePlayer);

        try {
            $games->leave($gamePlayer);
        } catch (IllegalAction $e) {
            throw ValidationException::withMessages(['game' => $e->getMessage()]);
        }

        return to_route('game-players.index');
    }

    /** @return array<string, mixed> */
    private function meta(): array
    {
        return [
            'title' => 'Joueurs des parties',
            'singular' => 'participation',
            'base' => route('game-players.index', absolute: false),
            'fields' => [
                ['name' => 'game_id', 'label' => 'Partie', 'type' => 'readonly', 'list' => true],
                ['name' => 'user_id', 'label' => 'Utilisateur', 'type' => 'readonly', 'list' => true],
                ['name' => 'side', 'label' => 'Camp', 'type' => 'select', 'list' => true, 'options' => [['value' => Actor::KILLER, 'label' => 'Tueur'], ['value' => Actor::SURVIVORS, 'label' => 'Survivants']]],
                ['name' => 'survivor_slots', 'label' => 'Survivants contrôlés (JSON)', 'type' => 'json', 'list' => true],
                ['name' => 'ready', 'label' => 'Prêt', 'type' => 'boolean', 'list' => true],
            ],
            'actions' => [],
        ];
    }
}
