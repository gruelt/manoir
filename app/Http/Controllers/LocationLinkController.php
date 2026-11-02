<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocationLinkRequest;
use App\Http\Resources\LocationLinkResource;
use App\Models\Location;
use App\Models\LocationLink;
use App\Models\Map;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LocationLinkController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', LocationLink::class);

        $items = LocationLink::query()
            ->with(['map', 'from', 'to'])
            ->when($request->integer('map_id'), fn ($q, int $id) => $q->where('map_id', $id))
            ->orderBy('map_id')->orderBy('from_location_id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/crud/Index', [
            'meta' => $this->meta(),
            'items' => LocationLinkResource::collection($items)->response()->getData(true),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', LocationLink::class);

        return Inertia::render('admin/crud/Form', [
            'meta' => $this->meta(),
            'item' => null,
        ]);
    }

    public function store(LocationLinkRequest $request): RedirectResponse
    {
        $this->authorize('create', LocationLink::class);

        $locationLink = LocationLink::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Liaison créé(e).']);

        return to_route('location-links.show', $locationLink);
    }

    public function show(LocationLink $locationLink): Response
    {
        $this->authorize('view', $locationLink);

        return Inertia::render('admin/crud/Show', [
            'meta' => $this->meta(),
            'item' => LocationLinkResource::make($locationLink->loadMissing(['map', 'from', 'to']))->resolve(),
        ]);
    }

    public function edit(LocationLink $locationLink): Response
    {
        $this->authorize('update', $locationLink);

        return Inertia::render('admin/crud/Form', [
            'meta' => $this->meta(),
            'item' => LocationLinkResource::make($locationLink)->resolve(),
        ]);
    }

    public function update(LocationLinkRequest $request, LocationLink $locationLink): RedirectResponse
    {
        $this->authorize('update', $locationLink);

        $locationLink->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modifications enregistrées.']);

        return to_route('location-links.show', $locationLink);
    }

    public function destroy(LocationLink $locationLink): RedirectResponse
    {
        $this->authorize('delete', $locationLink);

        $locationLink->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Liaison supprimé(e).']);

        return to_route('location-links.index');
    }

    /**
     * Description des champs pour les pages génériques admin/crud/*.
     *
     * @return array<string, mixed>
     */
    private function meta(): array
    {
        $options = [
            'locations' => Location::query()->with('map:id,code')->orderBy('map_id')->orderBy('code')->get()->map(fn ($l) => ['value' => $l->id, 'label' => "{$l->map->code} / {$l->code} {$l->name}", 'group' => $l->map_id])->all(),
            'maps' => Map::query()->orderBy('name')->get(['id', 'name', 'code'])->map(fn ($m) => ['value' => $m->id, 'label' => "{$m->name} ({$m->code})"])->all(),
        ];

        return [
            'title' => 'Liaisons',
            'singular' => 'liaison',
            'base' => route('location-links.index', absolute: false),
            'fields' => [
            ['name' => 'map_id', 'label' => 'Plateau', 'type' => 'relation', 'list' => true, 'options' => $options['maps'] ?? []],
            ['name' => 'from_location_id', 'label' => 'Lieu A', 'type' => 'relation', 'list' => true, 'options' => $options['locations'] ?? []],
            ['name' => 'to_location_id', 'label' => 'Lieu B', 'type' => 'relation', 'list' => true, 'options' => $options['locations'] ?? []],
            ['name' => 'type', 'label' => 'Type', 'type' => 'select', 'list' => true, 'options' => [['value' => 'open', 'label' => 'Passage ouvert'], ['value' => 'door', 'label' => 'Porte'], ['value' => 'secret_1', 'label' => 'Passage secret I'], ['value' => 'secret_2', 'label' => 'Passage secret II']]],
            ],
            'actions' => [],
        ];
    }
}
