<?php

namespace App\Http\Controllers;

use App\Http\Requests\KillerCharacterRequest;
use App\Http\Resources\KillerCharacterResource;
use App\Models\KillerCharacter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KillerCharacterController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', KillerCharacter::class);

        $items = KillerCharacter::query()
            ->withCount(['cards'])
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
            'items' => KillerCharacterResource::collection($items)->response()->getData(true),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', KillerCharacter::class);

        return Inertia::render('admin/crud/Form', [
            'meta' => $this->meta(),
            'item' => null,
        ]);
    }

    public function store(KillerCharacterRequest $request): RedirectResponse
    {
        $this->authorize('create', KillerCharacter::class);

        $killerCharacter = KillerCharacter::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tueur créé(e).']);

        return to_route('killer-characters.show', $killerCharacter);
    }

    public function show(KillerCharacter $killerCharacter): Response
    {
        $this->authorize('view', $killerCharacter);

        return Inertia::render('admin/crud/Show', [
            'meta' => $this->meta(),
            'item' => KillerCharacterResource::make($killerCharacter->loadCount(['cards']))->resolve(),
        ]);
    }

    public function edit(KillerCharacter $killerCharacter): Response
    {
        $this->authorize('update', $killerCharacter);

        return Inertia::render('admin/crud/Form', [
            'meta' => $this->meta(),
            'item' => KillerCharacterResource::make($killerCharacter)->resolve(),
        ]);
    }

    public function update(KillerCharacterRequest $request, KillerCharacter $killerCharacter): RedirectResponse
    {
        $this->authorize('update', $killerCharacter);

        $killerCharacter->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modifications enregistrées.']);

        return to_route('killer-characters.show', $killerCharacter);
    }

    public function destroy(KillerCharacter $killerCharacter): RedirectResponse
    {
        $this->authorize('delete', $killerCharacter);

        $killerCharacter->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tueur supprimé(e).']);

        return to_route('killer-characters.index');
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
            'title' => 'Tueurs',
            'singular' => 'tueur',
            'base' => route('killer-characters.index', absolute: false),
            'fields' => [
            ['name' => 'name', 'label' => 'Nom', 'type' => 'text', 'list' => true],
            ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'list' => true],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'list' => false],
            ['name' => 'base_strength', 'label' => 'Force de départ', 'type' => 'number', 'list' => true],
            ['name' => 'stealth_steps', 'label' => 'Pas en furtivité', 'type' => 'number', 'list' => false],
            ['name' => 'levels', 'label' => 'Niveaux (JSON)', 'type' => 'json', 'list' => false],
            ['name' => 'active', 'label' => 'Actif', 'type' => 'boolean', 'list' => true],
            ],
            'actions' => [],
        ];
    }
}
