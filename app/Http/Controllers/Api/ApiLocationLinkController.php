<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationLinkRequest;
use App\Http\Resources\LocationLinkResource;
use App\Models\LocationLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ApiLocationLinkController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', LocationLink::class);

        $items = LocationLink::query()
            ->with(['map', 'from', 'to'])
            ->when($request->integer('map_id'), fn ($q, int $id) => $q->where('map_id', $id))
            ->orderBy('map_id')->orderBy('from_location_id')
            ->paginate(min($request->integer('per_page', 50), 200));

        return LocationLinkResource::collection($items);
    }

    public function store(LocationLinkRequest $request): LocationLinkResource
    {
        $this->authorize('create', LocationLink::class);

        return LocationLinkResource::make(LocationLink::query()->create($request->validated()));
    }

    public function show(LocationLink $locationLink): LocationLinkResource
    {
        $this->authorize('view', $locationLink);

        return LocationLinkResource::make($locationLink->loadMissing(['map', 'from', 'to']));
    }

    public function update(LocationLinkRequest $request, LocationLink $locationLink): LocationLinkResource
    {
        $this->authorize('update', $locationLink);

        $locationLink->update($request->validated());

        return LocationLinkResource::make($locationLink);
    }

    public function destroy(LocationLink $locationLink): Response
    {
        $this->authorize('delete', $locationLink);

        $locationLink->delete();

        return response()->noContent();
    }
}
