<?php

namespace App\Http\Controllers;

use App\Http\Requests\GameRequest;
use App\Http\Resources\GameResource;
use App\Models\Game;
use App\Models\KillerCharacter;
use App\Models\Map;
use App\Services\GameService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administration des parties (toutes). Les joueurs passent par PlayController.
 */
class GameController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Game::class);

        $items = Game::query()
            ->with(['map'])
            ->withCount('players')
            ->when($request->string('search')->toString(), fn ($q, string $s) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$s}%")->orWhere('join_code', 'like', "%{$s}%")->orWhere('status', $s)))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/crud/Index', [
            'meta' => $this->meta(),
            'items' => GameResource::collection($items)->response()->getData(true),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Game::class);

        return Inertia::render('admin/crud/Form', ['meta' => $this->meta(), 'item' => null]);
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

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Partie créée.']);

        return to_route('games.show', $game);
    }

    public function show(Game $game): Response
    {
        $this->authorize('view', $game);

        return Inertia::render('admin/crud/Show', [
            'meta' => $this->meta(),
            'item' => GameResource::make($game->load('map')->loadCount('players'))->resolve(),
        ]);
    }

    public function edit(Game $game): Response
    {
        $this->authorize('update', $game);

        return Inertia::render('admin/crud/Form', ['meta' => $this->meta(), 'item' => GameResource::make($game)->resolve()]);
    }

    public function update(GameRequest $request, Game $game): RedirectResponse
    {
        $this->authorize('update', $game);

        // Plateau et tueur ne changent plus une fois la partie lancée.
        $data = $game->status === Game::LOBBY ? $request->validated() : $request->safe()->only(['name', 'description', 'active']);
        $game->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Partie mise à jour.']);

        return to_route('games.show', $game);
    }

    public function destroy(Game $game): RedirectResponse
    {
        $this->authorize('delete', $game);

        $game->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Partie supprimée.']);

        return to_route('games.index');
    }

    /** @return array<string, mixed> */
    private function meta(): array
    {
        $timers = array_map(fn ($s) => ['value' => $s, 'label' => "{$s} s"], array_values(array_filter(Game::TIMER_CHOICES)));

        return [
            'title' => 'Parties',
            'singular' => 'partie',
            'base' => route('games.index', absolute: false),
            'fields' => [
                ['name' => 'name', 'label' => 'Nom', 'type' => 'text', 'list' => true],
                ['name' => 'join_code', 'label' => 'Code', 'type' => 'readonly', 'list' => true],
                ['name' => 'status', 'label' => 'Statut', 'type' => 'readonly', 'list' => true],
                ['name' => 'map_id', 'label' => 'Plateau', 'type' => 'relation', 'list' => true, 'options' => Map::query()->where('active', true)->get()->map(fn ($m) => ['value' => $m->id, 'label' => $m->name])->all()],
                ['name' => 'killer_character_id', 'label' => 'Tueur', 'type' => 'relation', 'list' => false, 'options' => KillerCharacter::query()->where('active', true)->get()->map(fn ($k) => ['value' => $k->id, 'label' => $k->name])->all()],
                ['name' => 'turn_timer_seconds', 'label' => 'Minuteur par phase', 'type' => 'select', 'list' => true, 'options' => $timers],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'list' => false],
                ['name' => 'winner_side', 'label' => 'Vainqueur', 'type' => 'readonly', 'list' => true],
                ['name' => 'version', 'label' => 'Version', 'type' => 'readonly', 'list' => false],
                ['name' => 'active', 'label' => 'Active', 'type' => 'boolean', 'list' => false],
            ],
            'actions' => [['label' => 'Ouvrir la partie', 'href' => '/play/{id}', 'download' => false]],
        ];
    }
}
