<?php

namespace App\Http\Controllers;

use App\Http\Requests\SurvivorCharacterRequest;
use App\Http\Resources\SurvivorCharacterResource;
use App\Models\SurvivorCharacter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SurvivorCharacterController extends Controller
{
    public function index(Request $request): Response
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
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/crud/Index', [
            'meta' => $this->meta(),
            'items' => SurvivorCharacterResource::collection($items)->response()->getData(true),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', SurvivorCharacter::class);

        return Inertia::render('admin/crud/Form', [
            'meta' => $this->meta(),
            'item' => null,
        ]);
    }

    public function store(SurvivorCharacterRequest $request): RedirectResponse
    {
        $this->authorize('create', SurvivorCharacter::class);

        $survivorCharacter = SurvivorCharacter::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Survivant créé(e).']);

        return to_route('survivor-characters.show', $survivorCharacter);
    }

    public function show(SurvivorCharacter $survivorCharacter): Response
    {
        $this->authorize('view', $survivorCharacter);

        return Inertia::render('admin/crud/Show', [
            'meta' => $this->meta(),
            'item' => SurvivorCharacterResource::make($survivorCharacter)->resolve(),
        ]);
    }

    public function edit(SurvivorCharacter $survivorCharacter): Response
    {
        $this->authorize('update', $survivorCharacter);

        return Inertia::render('admin/crud/Form', [
            'meta' => $this->meta(),
            'item' => SurvivorCharacterResource::make($survivorCharacter)->resolve(),
        ]);
    }

    public function update(SurvivorCharacterRequest $request, SurvivorCharacter $survivorCharacter): RedirectResponse
    {
        $this->authorize('update', $survivorCharacter);

        $survivorCharacter->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modifications enregistrées.']);

        return to_route('survivor-characters.show', $survivorCharacter);
    }

    public function destroy(SurvivorCharacter $survivorCharacter): RedirectResponse
    {
        $this->authorize('delete', $survivorCharacter);

        $survivorCharacter->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Survivant supprimé(e).']);

        return to_route('survivor-characters.index');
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
            'title' => 'Survivants',
            'singular' => 'survivant',
            'base' => route('survivor-characters.index', absolute: false),
            'fields' => [
            ['name' => 'name', 'label' => 'Nom', 'type' => 'text', 'list' => true],
            ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'list' => true],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'list' => false],
            ['name' => 'ability_code', 'label' => 'Code de capacité', 'type' => 'text', 'list' => true],
            ['name' => 'ability_description', 'label' => 'Texte de la capacité', 'type' => 'textarea', 'list' => false],
            ['name' => 'inventory_size', 'label' => 'Taille d\'inventaire (vide = illimité)', 'type' => 'number', 'list' => true],
            ['name' => 'starting_items', 'label' => 'Objets de départ (JSON : codes de cartes)', 'type' => 'json', 'list' => false],
            ['name' => 'active', 'label' => 'Actif', 'type' => 'boolean', 'list' => true],
            ],
            'actions' => [],
        ];
    }
}
