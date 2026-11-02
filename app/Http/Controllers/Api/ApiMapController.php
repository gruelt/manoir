<?php

namespace App\Http\Controllers\Api;

use App\Game\Board\BoardValidator;
use App\Http\Controllers\Controller;
use App\Http\Requests\MapLayoutRequest;
use App\Http\Requests\MapRequest;
use App\Http\Resources\MapResource;
use App\Models\Map;
use App\Services\MapLayoutWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ApiMapController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Map::class);

        $items = Map::query()
            ->when($request->string('search')->toString(), function ($query, string $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(min($request->integer('per_page', 50), 200));

        return MapResource::collection($items);
    }

    public function store(MapRequest $request): MapResource
    {
        $this->authorize('create', Map::class);

        return MapResource::make(Map::query()->create($request->validated()));
    }

    public function show(Map $map): MapResource
    {
        $this->authorize('view', $map);

        return MapResource::make($map->loadCount(['locations', 'links']));
    }

    public function update(MapRequest $request, Map $map): MapResource
    {
        $this->authorize('update', $map);

        $map->update($request->validated());

        return MapResource::make($map);
    }

    public function destroy(Map $map): Response
    {
        $this->authorize('delete', $map);

        $map->delete();

        return response()->noContent();
    }

    /**
     * Remplace tous les lieux et liaisons du plateau (sauvegarde de l'éditeur).
     * Un plateau actif doit rester valide ; un brouillon peut être enregistré incomplet.
     */
    public function updateLayout(MapLayoutRequest $request, Map $map): JsonResponse
    {
        $this->authorize('update', $map);

        $board = MapLayoutWriter::boardFromPayload($request->validated('locations'), $request->validated('links'));
        $errors = (new BoardValidator)->validate($board);

        if ($map->active && $errors !== []) {
            return response()->json([
                'message' => 'Plateau actif : il doit rester valide. Désactive-le pour enregistrer un brouillon.',
                'board_errors' => $errors,
            ], 422);
        }

        MapLayoutWriter::write($map, $request->validated('locations'), $request->validated('links'));

        return response()->json([
            'map' => MapResource::make($map->fresh()->loadCount(['locations', 'links'])),
            'location_ids' => $map->locations()->pluck('id', 'code'),
            'board_errors' => $errors,
        ]);
    }

    /** Valide un plateau sans l'enregistrer (bouton « Vérifier » de l'éditeur). */
    public function validateLayout(MapLayoutRequest $request, Map $map): JsonResponse
    {
        $this->authorize('view', $map);

        $board = MapLayoutWriter::boardFromPayload($request->validated('locations'), $request->validated('links'));

        return response()->json(['board_errors' => (new BoardValidator)->validate($board)]);
    }
}
