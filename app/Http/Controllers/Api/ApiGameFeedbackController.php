<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GameFeedbackRequest;
use App\Http\Resources\GameFeedbackResource;
use App\Models\Game;
use App\Models\GameFeedback;
use App\Services\FeedbackRecorder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ApiGameFeedbackController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', GameFeedback::class);

        return GameFeedbackResource::collection(
            GameFeedback::query()->with('user')
                ->when($request->integer('game_id'), fn ($q, int $id) => $q->where('game_id', $id))
                ->latest('id')->paginate(50),
        );
    }

    /** Dépôt (ou remplacement) de l'avis d'un joueur sur une partie terminée. */
    public function store(GameFeedbackRequest $request): GameFeedbackResource
    {
        $this->authorize('create', GameFeedback::class);

        $game = Game::query()->findOrFail($request->validated('game_id'));
        $this->authorize('view', $game);

        return GameFeedbackResource::make(FeedbackRecorder::record($game, $request->user(), $request->validated()));
    }

    public function show(GameFeedback $gameFeedback): GameFeedbackResource
    {
        $this->authorize('view', $gameFeedback);

        return GameFeedbackResource::make($gameFeedback->load('user'));
    }

    public function update(GameFeedbackRequest $request, GameFeedback $gameFeedback): GameFeedbackResource
    {
        $this->authorize('update', $gameFeedback);

        $gameFeedback->update($request->validated());

        return GameFeedbackResource::make($gameFeedback);
    }

    public function destroy(GameFeedback $gameFeedback): Response
    {
        $this->authorize('delete', $gameFeedback);

        $gameFeedback->delete();

        return response()->noContent();
    }
}
