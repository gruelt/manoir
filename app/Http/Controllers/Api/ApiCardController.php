<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CardRequest;
use App\Http\Resources\CardResource;
use App\Models\Card;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ApiCardController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Card::class);

        $items = Card::query()
            ->with(['killerCharacter'])
            ->when($request->string('search')->toString(), function ($query, string $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('deck', 'like', "%{$search}%");
                });
            })
            ->orderBy('deck')->orderBy('name')
            ->paginate(min($request->integer('per_page', 50), 200));

        return CardResource::collection($items);
    }

    public function store(CardRequest $request): CardResource
    {
        $this->authorize('create', Card::class);

        return CardResource::make(Card::query()->create($request->validated()));
    }

    public function show(Card $card): CardResource
    {
        $this->authorize('view', $card);

        return CardResource::make($card->loadMissing(['killerCharacter']));
    }

    public function update(CardRequest $request, Card $card): CardResource
    {
        $this->authorize('update', $card);

        $card->update($request->validated());

        return CardResource::make($card);
    }

    public function destroy(Card $card): Response
    {
        $this->authorize('delete', $card);

        $card->delete();

        return response()->noContent();
    }
}
