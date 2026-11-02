<?php

namespace App\Http\Controllers;

use App\Http\Resources\GameEventResource;
use App\Models\GameEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Journal des parties (administration, lecture seule). Les méthodes d'écriture existent
 * pour respecter le contrat resource, mais la policy les refuse toujours.
 */
class GameEventController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', GameEvent::class);

        $items = GameEvent::query()
            ->when($request->integer('game_id'), fn ($q, int $id) => $q->where('game_id', $id))
            ->when($request->string('search')->toString(), fn ($q, string $s) => $q->where('type', 'like', "%{$s}%"))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('admin/crud/Index', [
            'meta' => $this->meta(),
            'items' => GameEventResource::collection($items)->response()->getData(true),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', GameEvent::class);
        abort(404);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', GameEvent::class);
        abort(404);
    }

    public function show(GameEvent $gameEvent): Response
    {
        $this->authorize('view', $gameEvent);

        return Inertia::render('admin/crud/Show', [
            'meta' => $this->meta(),
            'item' => GameEventResource::make($gameEvent)->resolve(),
        ]);
    }

    public function edit(GameEvent $gameEvent): Response
    {
        $this->authorize('update', $gameEvent);
        abort(404);
    }

    public function update(Request $request, GameEvent $gameEvent): RedirectResponse
    {
        $this->authorize('update', $gameEvent);
        abort(404);
    }

    public function destroy(GameEvent $gameEvent): RedirectResponse
    {
        $this->authorize('delete', $gameEvent);
        abort(404);
    }

    /** @return array<string, mixed> */
    private function meta(): array
    {
        return [
            'title' => 'Journal des parties',
            'singular' => 'événement',
            'base' => route('game-events.index', absolute: false),
            'fields' => [
                ['name' => 'game_id', 'label' => 'Partie', 'type' => 'readonly', 'list' => true],
                ['name' => 'sequence', 'label' => 'N°', 'type' => 'readonly', 'list' => true],
                ['name' => 'type', 'label' => 'Type', 'type' => 'readonly', 'list' => true],
                ['name' => 'visibility', 'label' => 'Visible par', 'type' => 'readonly', 'list' => true],
                ['name' => 'payload', 'label' => 'Données', 'type' => 'json', 'list' => false],
                ['name' => 'created_at', 'label' => 'Date', 'type' => 'readonly', 'list' => true],
            ],
            'actions' => [],
            'readonly' => true,
        ];
    }
}
