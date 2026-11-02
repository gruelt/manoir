<?php

namespace App\Http\Controllers;

use App\Http\Requests\MapRequest;
use App\Http\Resources\MapResource;
use App\Models\Map;
use App\Services\MapLayoutWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MapController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Map::class);

        $items = Map::query()
            ->withCount(['locations', 'links'])
            ->when($request->string('search')->toString(), function ($query, string $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/crud/Index', [
            'meta' => $this->meta(),
            'items' => MapResource::collection($items)->response()->getData(true),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Map::class);

        return Inertia::render('admin/crud/Form', [
            'meta' => $this->meta(),
            'item' => null,
        ]);
    }

    public function store(MapRequest $request): RedirectResponse
    {
        $this->authorize('create', Map::class);

        $map = Map::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Plateau créé(e).']);

        return to_route('maps.show', $map);
    }

    public function show(Map $map): Response
    {
        $this->authorize('view', $map);

        return Inertia::render('admin/crud/Show', [
            'meta' => $this->meta(),
            'item' => MapResource::make($map->loadCount(['locations', 'links']))->resolve(),
        ]);
    }

    public function edit(Map $map): Response
    {
        $this->authorize('update', $map);

        return Inertia::render('admin/crud/Form', [
            'meta' => $this->meta(),
            'item' => MapResource::make($map)->resolve(),
        ]);
    }

    public function update(MapRequest $request, Map $map): RedirectResponse
    {
        $this->authorize('update', $map);

        $map->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modifications enregistrées.']);

        return to_route('maps.show', $map);
    }

    public function destroy(Map $map): RedirectResponse
    {
        $this->authorize('delete', $map);

        $map->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Plateau supprimé(e).']);

        return to_route('maps.index');
    }

    /** Éditeur visuel du plateau. */
    public function editor(Map $map): Response
    {
        $this->authorize('update', $map);

        $map->load(['locations', 'links']);

        return Inertia::render('admin/maps/Editor', [
            'map' => MapResource::make($map)->resolve(),
            'locations' => $map->locations->map(fn ($l) => [
                'id' => $l->id,
                'code' => $l->code,
                'name' => $l->name,
                'zone' => $l->zone,
                'is_item_location' => $l->is_item_location,
                'is_radio' => $l->is_radio,
                'exit_type' => $l->exit_type,
                'x' => $l->x,
                'y' => $l->y,
            ])->values(),
            'links' => $map->links->map(fn ($k) => [
                'from' => $map->locations->firstWhere('id', $k->from_location_id)?->code,
                'to' => $map->locations->firstWhere('id', $k->to_location_id)?->code,
                'type' => $k->type,
            ])->values(),
            'urls' => [
                'save' => route('api.maps.layout.update', $map, absolute: false),
                'validate' => route('api.maps.layout.validate', $map, absolute: false),
                'show' => route('maps.show', $map, absolute: false),
                'export' => route('maps.export', $map, absolute: false),
            ],
        ]);
    }

    /** Télécharge le plateau sous forme de fichier de données (database/data/maps/{code}.php). */
    public function export(Map $map): \Symfony\Component\HttpFoundation\Response
    {
        $this->authorize('view', $map);

        return response(MapLayoutWriter::export($map), 200, [
            'Content-Type' => 'text/x-php; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$map->code.'.php"',
        ]);
    }

    /**
     * Description des champs pour les pages génériques admin/crud/*.
     *
     * @return array<string, mixed>
     */
    private function meta(): array
    {
        $options = [

        ];

        return [
            'title' => 'Plateaux',
            'singular' => 'plateau',
            'base' => route('maps.index', absolute: false),
            'fields' => [
            ['name' => 'name', 'label' => 'Nom', 'type' => 'text', 'list' => true],
            ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'list' => true],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'list' => false],
            ['name' => 'width', 'label' => 'Largeur du canevas', 'type' => 'number', 'list' => false],
            ['name' => 'height', 'label' => 'Hauteur du canevas', 'type' => 'number', 'list' => false],
            ['name' => 'active', 'label' => 'Actif (plateau valide uniquement)', 'type' => 'boolean', 'list' => true],
            ],
            'actions' => [['label' => 'Ouvrir l\'éditeur', 'href' => '/admin/maps/{id}/editor', 'download' => false], ['label' => 'Exporter (fichier de données)', 'href' => '/admin/maps/{id}/export', 'download' => true]],
        ];
    }
}
