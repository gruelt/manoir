<?php

namespace App\Http\Controllers;

use App\Http\Requests\GameFeedbackRequest;
use App\Http\Resources\GameFeedbackResource;
use App\Models\Game;
use App\Models\GameFeedback;
use App\Services\FeedbackRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Avis des joueurs (administration). Les joueurs déposent leur avis depuis la fin de partie. */
class GameFeedbackController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', GameFeedback::class);

        $items = GameFeedback::query()
            ->with('user')
            ->when($request->string('search')->toString(), fn ($q, string $s) => $q->where('comment', 'like', "%{$s}%")->orWhere('balance', $s))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/crud/Index', [
            'meta' => $this->meta(),
            'items' => GameFeedbackResource::collection($items)->response()->getData(true),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', GameFeedback::class);

        return Inertia::render('admin/crud/Form', ['meta' => $this->meta(), 'item' => null]);
    }

    public function store(GameFeedbackRequest $request): RedirectResponse
    {
        $this->authorize('create', GameFeedback::class);

        $game = Game::query()->findOrFail($request->validated('game_id'));
        $this->authorize('view', $game);
        $feedback = FeedbackRecorder::record($game, $request->user(), $request->validated());

        return to_route('game-feedbacks.show', $feedback);
    }

    public function show(GameFeedback $gameFeedback): Response
    {
        $this->authorize('view', $gameFeedback);

        return Inertia::render('admin/crud/Show', [
            'meta' => $this->meta(),
            'item' => GameFeedbackResource::make($gameFeedback->load('user'))->resolve(),
        ]);
    }

    public function edit(GameFeedback $gameFeedback): Response
    {
        $this->authorize('update', $gameFeedback);

        return Inertia::render('admin/crud/Form', ['meta' => $this->meta(), 'item' => GameFeedbackResource::make($gameFeedback)->resolve()]);
    }

    public function update(GameFeedbackRequest $request, GameFeedback $gameFeedback): RedirectResponse
    {
        $this->authorize('update', $gameFeedback);

        $gameFeedback->update($request->validated());

        return to_route('game-feedbacks.show', $gameFeedback);
    }

    public function destroy(GameFeedback $gameFeedback): RedirectResponse
    {
        $this->authorize('delete', $gameFeedback);

        $gameFeedback->delete();

        return to_route('game-feedbacks.index');
    }

    /** @return array<string, mixed> */
    private function meta(): array
    {
        $balances = [
            ['value' => 'killer_too_strong', 'label' => 'Tueur trop fort'],
            ['value' => 'balanced', 'label' => 'Équilibré'],
            ['value' => 'survivors_too_strong', 'label' => 'Survivants trop forts'],
        ];

        return [
            'title' => 'Avis des joueurs',
            'singular' => 'avis',
            'base' => route('game-feedbacks.index', absolute: false),
            'fields' => [
                ['name' => 'game_id', 'label' => 'Partie', 'type' => 'number', 'list' => true],
                ['name' => 'side', 'label' => 'Camp', 'type' => 'readonly', 'list' => true],
                ['name' => 'rating', 'label' => 'Plaisir (1 à 5)', 'type' => 'number', 'list' => true],
                ['name' => 'balance', 'label' => 'Équilibre', 'type' => 'select', 'list' => true, 'options' => $balances],
                ['name' => 'comment', 'label' => 'Commentaire', 'type' => 'textarea', 'list' => true],
            ],
            'actions' => [],
        ];
    }
}
