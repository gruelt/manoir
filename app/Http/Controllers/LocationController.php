<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Models\Map;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LocationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Location::class);

        $items = Location::query()
            ->with(['map'])
            ->when($request->string('search')->toString(), function ($query, string $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($request->integer('map_id'), fn ($q, int $id) => $q->where('map_id', $id))
            ->orderBy('map_id')->orderBy('code')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/crud/Index', [
            'meta' => $this->meta(),
            'items' => LocationResource::collection($items)->response()->getData(true),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Location::class);

        return Inertia::render('admin/crud/Form', [
            'meta' => $this->meta(),
            'item' => null,
        ]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        $this->authorize('create', Location::class);

        $location = Location::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lieu créé(e).']);

        return to_route('locations.show', $location);
    }

    public function show(Location $location): Response
    {
        $this->authorize('view', $location);

        return Inertia::render('admin/crud/Show', [
            'meta' => $this->meta(),
            'item' => LocationResource::make($location->loadMissing(['map']))->resolve(),
        ]);
    }

    public function edit(Location $location): Response
    {
        $this->authorize('update', $location);

        return Inertia::render('admin/crud/Form', [
            'meta' => $this->meta(),
            'item' => LocationResource::make($location)->resolve(),
        ]);
    }

    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $this->authorize('update', $location);

        $location->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modifications enregistrées.']);

        return to_route('locations.show', $location);
    }

    public function destroy(Location $location): RedirectResponse
    {
        $this->authorize('delete', $location);

        $location->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Lieu supprimé(e).']);

        return to_route('locations.index');
    }

    /**
     * Description des champs pour les pages génériques admin/crud/*.
     *
     * @return array<string, mixed>
     */
    private function meta(): array
    {
        $options = [
            'maps' => Map::query()->orderBy('name')->get(['id', 'name', 'code'])->map(fn ($m) => ['value' => $m->id, 'label' => "{$m->name} ({$m->code})"])->all(),
        ];

        return [
            'title' => 'Lieux',
            'singular' => 'lieu',
            'base' => route('locations.index', absolute: false),
            'fields' => [
            ['name' => 'map_id', 'label' => 'Plateau', 'type' => 'relation', 'list' => true, 'options' => $options['maps'] ?? []],
            ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'list' => true],
            ['name' => 'name', 'label' => 'Nom', 'type' => 'text', 'list' => true],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'list' => false],
            ['name' => 'zone', 'label' => 'Zone', 'type' => 'select', 'list' => true, 'options' => [['value' => 'red', 'label' => 'Rouge'], ['value' => 'blue', 'label' => 'Bleue'], ['value' => 'green', 'label' => 'Verte']]],
            ['name' => 'is_item_location', 'label' => 'Lieu à objets', 'type' => 'boolean', 'list' => true],
            ['name' => 'is_radio', 'label' => 'Radio', 'type' => 'boolean', 'list' => false],
            ['name' => 'exit_type', 'label' => 'Sortie', 'type' => 'select', 'list' => false, 'options' => [['value' => 'main', 'label' => 'Sortie principale'], ['value' => 'hidden', 'label' => 'Sortie cachée']]],
            ['name' => 'x', 'label' => 'X', 'type' => 'number', 'list' => false],
            ['name' => 'y', 'label' => 'Y', 'type' => 'number', 'list' => false],
            ['name' => 'active', 'label' => 'Actif', 'type' => 'boolean', 'list' => false],
            ],
            'actions' => [],
        ];
    }
}
