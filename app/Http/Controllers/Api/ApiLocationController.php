<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ApiLocationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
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
            ->paginate(min($request->integer('per_page', 50), 200));

        return LocationResource::collection($items);
    }

    public function store(LocationRequest $request): LocationResource
    {
        $this->authorize('create', Location::class);

        return LocationResource::make(Location::query()->create($request->validated()));
    }

    public function show(Location $location): LocationResource
    {
        $this->authorize('view', $location);

        return LocationResource::make($location->loadMissing(['map']));
    }

    public function update(LocationRequest $request, Location $location): LocationResource
    {
        $this->authorize('update', $location);

        $location->update($request->validated());

        return LocationResource::make($location);
    }

    public function destroy(Location $location): Response
    {
        $this->authorize('delete', $location);

        $location->delete();

        return response()->noContent();
    }
}
