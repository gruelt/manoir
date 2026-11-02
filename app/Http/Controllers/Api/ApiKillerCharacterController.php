<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\KillerCharacterRequest;
use App\Http\Resources\KillerCharacterResource;
use App\Models\KillerCharacter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ApiKillerCharacterController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', KillerCharacter::class);

        $items = KillerCharacter::query()
            ->when($request->string('search')->toString(), function ($query, string $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(min($request->integer('per_page', 50), 200));

        return KillerCharacterResource::collection($items);
    }

    public function store(KillerCharacterRequest $request): KillerCharacterResource
    {
        $this->authorize('create', KillerCharacter::class);

        return KillerCharacterResource::make(KillerCharacter::query()->create($request->validated()));
    }

    public function show(KillerCharacter $killerCharacter): KillerCharacterResource
    {
        $this->authorize('view', $killerCharacter);

        return KillerCharacterResource::make($killerCharacter->loadCount(['cards']));
    }

    public function update(KillerCharacterRequest $request, KillerCharacter $killerCharacter): KillerCharacterResource
    {
        $this->authorize('update', $killerCharacter);

        $killerCharacter->update($request->validated());

        return KillerCharacterResource::make($killerCharacter);
    }

    public function destroy(KillerCharacter $killerCharacter): Response
    {
        $this->authorize('delete', $killerCharacter);

        $killerCharacter->delete();

        return response()->noContent();
    }
}
