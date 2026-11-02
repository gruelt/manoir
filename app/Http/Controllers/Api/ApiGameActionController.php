<?php

namespace App\Http\Controllers\Api;

use App\Game\GameEngine;
use App\Http\Controllers\Controller;
use App\Http\Resources\GamePlayViewResource;
use App\Models\Game;
use App\Services\GameService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Seul point d'entrée des actions de jeu (hors checklist : pas de modèle GameAction).
 * Corps : { "version": 42, "type": "survivor.move", "survivor": "S1", "to": "B2" }
 *
 * Réponses : 200 projection à jour · 409 version périmée · 422 action refusée par les règles.
 */
class ApiGameActionController extends Controller
{
    public function store(Request $request, Game $game, GameService $games): GamePlayViewResource
    {
        $this->authorize('play', $game);

        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'type' => ['required', 'string', Rule::in(array_keys(GameEngine::COMMANDS))],
            'survivor' => ['sometimes', 'string', 'max:5'],
            'to' => ['sometimes', 'nullable', 'string', 'max:10'],
            'path' => ['sometimes', 'array', 'max:5'],
            'path.*' => ['string', 'max:10'],
            'item' => ['sometimes', 'string', 'max:80'],
            'target' => ['sometimes', 'string', 'max:5'],
            'card' => ['sometimes', 'string', 'max:80'],
            'discard' => ['sometimes', 'array', 'max:5'],
            'discard.*' => ['string', 'max:80'],
            'zone' => ['sometimes', 'string', 'in:red,blue,green'],
            'keep' => ['sometimes', 'integer', 'min:0', 'max:5'],
        ]);

        $version = (int) $input['version'];
        unset($input['version']);

        $game = $games->act($game, $request->user(), $input, $version);

        return GamePlayViewResource::make($game->load('players'))->forPlayer($game->playerFor($request->user()));
    }
}
