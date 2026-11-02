<?php

namespace App\Http\Controllers;

use App\Http\Requests\CardRequest;
use App\Http\Resources\CardResource;
use App\Models\Card;
use App\Models\KillerCharacter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CardController extends Controller
{
    public function index(Request $request): Response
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
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/crud/Index', [
            'meta' => $this->meta(),
            'items' => CardResource::collection($items)->response()->getData(true),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Card::class);

        return Inertia::render('admin/crud/Form', [
            'meta' => $this->meta(),
            'item' => null,
        ]);
    }

    public function store(CardRequest $request): RedirectResponse
    {
        $this->authorize('create', Card::class);

        $card = Card::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Carte créé(e).']);

        return to_route('cards.show', $card);
    }

    public function show(Card $card): Response
    {
        $this->authorize('view', $card);

        return Inertia::render('admin/crud/Show', [
            'meta' => $this->meta(),
            'item' => CardResource::make($card->loadMissing(['killerCharacter']))->resolve(),
        ]);
    }

    public function edit(Card $card): Response
    {
        $this->authorize('update', $card);

        return Inertia::render('admin/crud/Form', [
            'meta' => $this->meta(),
            'item' => CardResource::make($card)->resolve(),
        ]);
    }

    public function update(CardRequest $request, Card $card): RedirectResponse
    {
        $this->authorize('update', $card);

        $card->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Modifications enregistrées.']);

        return to_route('cards.show', $card);
    }

    public function destroy(Card $card): RedirectResponse
    {
        $this->authorize('delete', $card);

        $card->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Carte supprimé(e).']);

        return to_route('cards.index');
    }

    /**
     * Description des champs pour les pages génériques admin/crud/*.
     *
     * @return array<string, mixed>
     */
    private function meta(): array
    {
        $options = [
            'killers' => KillerCharacter::query()->orderBy('name')->get(['id', 'name'])->map(fn ($k) => ['value' => $k->id, 'label' => $k->name])->all(),
        ];

        return [
            'title' => 'Cartes',
            'singular' => 'carte',
            'base' => route('cards.index', absolute: false),
            'fields' => [
            ['name' => 'name', 'label' => 'Nom', 'type' => 'text', 'list' => true],
            ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'list' => true],
            ['name' => 'description', 'label' => 'Texte de la carte', 'type' => 'textarea', 'list' => false],
            ['name' => 'deck', 'label' => 'Deck', 'type' => 'select', 'list' => true, 'options' => [['value' => 'skill', 'label' => 'Compétence (Tueur)'], ['value' => 'search', 'label' => 'Fouille'], ['value' => 'discover', 'label' => 'Découverte'], ['value' => 'start', 'label' => 'Objet de départ']]],
            ['name' => 'killer_character_id', 'label' => 'Tueur (cartes de compétence)', 'type' => 'relation', 'list' => true, 'options' => $options['killers'] ?? []],
            ['name' => 'speed', 'label' => 'Vitesse', 'type' => 'select', 'list' => true, 'options' => [['value' => 'fast', 'label' => 'Rapide'], ['value' => 'slow', 'label' => 'Lente'], ['value' => 'special', 'label' => 'Spéciale'], ['value' => 'attack', 'label' => 'Attaque']]],
            ['name' => 'cost', 'label' => 'Coût (cartes défaussées)', 'type' => 'number', 'list' => true],
            ['name' => 'noisy', 'label' => 'Bruyante', 'type' => 'boolean', 'list' => false],
            ['name' => 'permanent', 'label' => 'Permanente (∞)', 'type' => 'boolean', 'list' => false],
            ['name' => 'unlock_level', 'label' => 'Niveau de déblocage', 'type' => 'number', 'list' => false],
            ['name' => 'effect_code', 'label' => 'Code d\'effet', 'type' => 'text', 'list' => false],
            ['name' => 'params', 'label' => 'Paramètres (JSON)', 'type' => 'json', 'list' => false],
            ['name' => 'copies', 'label' => 'Exemplaires', 'type' => 'number', 'list' => true],
            ['name' => 'active', 'label' => 'Active', 'type' => 'boolean', 'list' => false],
            ],
            'actions' => [],
        ];
    }
}
