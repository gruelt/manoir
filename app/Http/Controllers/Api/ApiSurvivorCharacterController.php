<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurvivorCharacterRequest;
use App\Http\Resources\SurvivorCharacterResource;
use App\Models\SurvivorCharacter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ApiSurvivorCharacterController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', SurvivorCharacter::class);

        $items = SurvivorCharacter::query()
            ->when($request->string('search')->toString(), function ($query, string $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(min($request->integer('per_page', 50), 200));

        return SurvivorCharacterResource::collection($items);
    }

    public function store(SurvivorCharacterRequest $request): SurvivorCharacterResource
    {
        $this->authorize('create', SurvivorCharacter::class);

        return SurvivorCharacterResource::make(SurvivorCharacter::query()->create($request->validated()));
    }

    public function show(SurvivorCharacter $survivorCharacter): SurvivorCharacterResource
    {
        $this->authorize('view', $survivorCharacter);

        return SurvivorCharacterResource::make($survivorCharacter);
    }

    public function update(SurvivorCharacterRequest $request, SurvivorCharacter $survivorCharacter): SurvivorCharacterResource
    {
        $this->authorize('update', $survivorCharacter);

        $survivorCharacter->update($request->validated());

        return SurvivorCharacterResource::make($survivorCharacter);
    }

    public function destroy(SurvivorCharacter $survivorCharacter): Response
    {
        $this->authorize('delete', $survivorCharacter);

        $survivorCharacter->delete();

        return response()->noContent();
    }
}
