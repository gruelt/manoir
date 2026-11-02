<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GameEventResource;
use App\Models\Game;
use App\Models\GameEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Journal. Un joueur ne reçoit que les événements visibles par son camp ;
 * l'admin global (viewAny) reçoit tout.
 */
class ApiGameEventController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $game = $request->integer('game_id') ? Game::query()->findOrFail($request->integer('game_id')) : null;
        $isAdmin = $request->user()->can('viewAny', GameEvent::class);

        if (! $isAdmin) {
            abort_unless($game && $request->user()->can('view', $game), 403);
        }

        $side = $isAdmin ? null : ($game?->playerFor($request->user())?->side ?? 'public');

        return GameEventResource::collection(
            GameEvent::query()
                ->when($game, fn ($q) => $q->where('game_id', $game->id))
                ->visibleTo($side)
                ->when($request->integer('after'), fn ($q, int $seq) => $q->where('sequence', '>', $seq))
                ->orderBy('sequence')
                ->limit(500)
                ->get(),
        );
    }

    public function show(GameEvent $gameEvent): GameEventResource
    {
        $this->authorize('view', $gameEvent);

        $side = $gameEvent->game->playerFor(request()->user())?->side;
        abort_if($side !== null && ! in_array($gameEvent->visibility, ['public', $side], true), 403);

        return GameEventResource::make($gameEvent);
    }

    public function store(): never
    {
        $this->authorize('create', GameEvent::class);
        abort(405);
    }

    public function update(GameEvent $gameEvent): never
    {
        $this->authorize('update', $gameEvent);
        abort(405);
    }

    public function destroy(GameEvent $gameEvent): never
    {
        $this->authorize('delete', $gameEvent);
        abort(405);
    }
}
