<?php

namespace Tests\Feature\Game;

use App\Game\Phase;
use App\Jobs\ExpireTurn;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\Map;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use App\Services\GameService;
use Database\Seeders\MapSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GameFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $host;

    private User $friend;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, MapSeeder::class]);
        $this->host = User::factory()->create(['name' => 'Hôte']);
        $this->friend = User::factory()->create(['name' => 'Amie']);
    }

    private function map(): Map
    {
        return Map::query()->where('code', 'hautes-brumes')->firstOrFail();
    }

    private function createGame(?int $timer = null): Game
    {
        $this->actingAs($this->host)->post('/play', [
            'name' => 'Test', 'map_id' => $this->map()->id, 'turn_timer_seconds' => $timer,
        ])->assertRedirect();

        return Game::query()->latest('id')->firstOrFail();
    }

    /** Hôte = Tueur, amie = les trois Survivants, partie lancée. */
    private function startedGame(?int $timer = null): Game
    {
        $game = $this->createGame($timer);
        $this->actingAs($this->friend)->post('/admin/game-players', ['join_code' => $game->join_code])->assertRedirect("/play/{$game->id}");

        $hostPlayer = $game->players()->where('user_id', $this->host->id)->firstOrFail();
        $friendPlayer = $game->players()->where('user_id', $this->friend->id)->firstOrFail();

        $this->actingAs($this->host)->putJson("/api/game-players/{$hostPlayer->id}", ['side' => 'killer', 'ready' => true])->assertOk();
        $this->actingAs($this->friend)->putJson("/api/game-players/{$friendPlayer->id}", ['side' => 'survivors', 'survivor_slots' => ['S1', 'S2', 'S3'], 'ready' => true])->assertOk();

        $this->actingAs($this->host)->postJson("/api/games/{$game->id}/start")->assertOk();

        return $game->fresh();
    }

    private function act(User $user, Game $game, array $input, ?int $version = null)
    {
        return $this->actingAs($user)->postJson("/api/games/{$game->id}/actions", ['version' => $version ?? $game->fresh()->version, ...$input]);
    }

    public function test_creating_a_game_makes_the_creator_host_with_scoped_roles(): void
    {
        $game = $this->createGame();

        $this->assertSame(Game::LOBBY, $game->status);
        $this->assertSame(6, strlen($game->join_code));
        foreach ([Role::GAME_VIEW, Role::GAME_PLAY, Role::GAME_MANAGE] as $role) {
            $this->assertTrue(RoleUser::query()->where('user_id', $this->host->id)->where('game_id', $game->id)
                ->whereHas('role', fn ($q) => $q->where('name', $role))->exists(), $role);
        }
    }

    public function test_strangers_cannot_see_a_game_and_wrong_codes_fail(): void
    {
        $game = $this->createGame();

        $this->actingAs($this->friend)->get("/play/{$game->id}")->assertForbidden();
        $this->actingAs($this->friend)->getJson("/api/games/{$game->id}/state")->assertForbidden();
        $this->actingAs($this->friend)->post('/admin/game-players', ['join_code' => 'ZZZZZZ'])->assertSessionHasErrors('join_code');
    }

    public function test_lobby_conflicts_are_refused(): void
    {
        $game = $this->createGame();
        $this->actingAs($this->friend)->post('/admin/game-players', ['join_code' => $game->join_code]);
        $hostPlayer = $game->players()->where('user_id', $this->host->id)->first();
        $friendPlayer = $game->players()->where('user_id', $this->friend->id)->first();

        $this->actingAs($this->host)->putJson("/api/game-players/{$hostPlayer->id}", ['side' => 'killer'])->assertOk();
        $this->actingAs($this->friend)->putJson("/api/game-players/{$friendPlayer->id}", ['side' => 'killer'])
            ->assertStatus(422)->assertJsonPath('reason', 'killer_taken');

        // On ne modifie pas la participation d'un autre joueur.
        $this->actingAs($this->friend)->putJson("/api/game-players/{$hostPlayer->id}", ['side' => 'survivors'])->assertForbidden();

        $this->actingAs($this->host)->postJson("/api/games/{$game->id}/start")
            ->assertStatus(422)->assertJsonPath('reason', 'cannot_start');
        $this->actingAs($this->friend)->postJson("/api/games/{$game->id}/start")->assertForbidden();
    }

    public function test_starting_initialises_the_engine_and_locks_the_map(): void
    {
        $game = $this->startedGame();

        $this->assertSame(Game::PLAYING, $game->status);
        $this->assertSame(1, $game->version);
        $this->assertSame('survivors.actions', $game->state['phase']);
        $this->assertTrue($this->map()->isLocked());
        $this->assertSame(1, GameEvent::query()->where('game_id', $game->id)->count());
    }

    public function test_each_side_only_receives_its_projection(): void
    {
        $game = $this->startedGame();

        $killer = $this->actingAs($this->host)->getJson("/api/games/{$game->id}/state")->assertOk()->json('data.play');
        $this->assertSame('killer', $killer['side']);
        $this->assertNull($killer['view']['survivors']['S1']['location']);
        $this->assertArrayHasKey('hand', $killer['view']['killer']);
        $this->assertArrayNotHasKey('state', $this->actingAs($this->host)->getJson("/api/games/{$game->id}/state")->json('data'));

        $survivors = $this->actingAs($this->friend)->getJson("/api/games/{$game->id}/state")->json('data.play');
        $this->assertSame('R1', $survivors['view']['survivors']['S1']['location']);
        $this->assertArrayNotHasKey('hand', $survivors['view']['killer']);
        $this->assertNotEmpty(array_filter($survivors['actions'], fn ($a) => $a['type'] === 'survivor.move'));
    }

    public function test_actions_advance_the_game_with_versions(): void
    {
        $game = $this->startedGame();

        $this->act($this->friend, $game, ['type' => 'survivor.move', 'survivor' => 'S1', 'to' => 'R3'])->assertOk()
            ->assertJsonPath('data.version', 2);

        // Version périmée → 409, rien ne change.
        $this->act($this->friend, $game, ['type' => 'survivor.pass', 'survivor' => 'S2'], version: 1)
            ->assertStatus(409)->assertJsonPath('reason', 'stale_version')->assertJsonPath('version', 2);

        // Règle violée → 422 avec un code stable.
        $this->act($this->friend, $game, ['type' => 'survivor.move', 'survivor' => 'S1', 'to' => 'R4'])
            ->assertStatus(422)->assertJsonPath('reason', 'already_acted');

        // Mauvais camp.
        $this->act($this->host, $game, ['type' => 'survivor.pass', 'survivor' => 'S2'])
            ->assertStatus(422)->assertJsonPath('reason', 'wrong_side');

        $this->act($this->friend, $game, ['type' => 'survivor.pass', 'survivor' => 'S2'])->assertOk();
        $this->act($this->friend, $game, ['type' => 'survivor.pass', 'survivor' => 'S3'])->assertOk();
        $this->act($this->friend, $game, ['type' => 'survivors.end_turn'])->assertOk()
            ->assertJsonPath('data.play.view.phase', 'survivors.discover');
        $this->act($this->friend, $game, ['type' => 'survivors.discover', 'survivor' => 'S1'])->assertOk()
            ->assertJsonCount(2, 'data.play.view.discovering.cards');
        $this->act($this->friend, $game, ['type' => 'survivors.discover', 'keep' => 0])->assertOk()
            ->assertJsonPath('data.play.view.phase', 'killer.actions');

        // Le Tueur ne voit jamais la découverte.
        $this->assertArrayNotHasKey('discovering', $this->actingAs($this->host)->getJson("/api/games/{$game->id}/state")->json('data.play.view'));

        $this->act($this->host, $game, ['type' => 'killer.end_turn'])->assertOk();
        $this->assertSame(2, $game->fresh()->state['round']);
        $this->assertSame(8, $game->fresh()->version);
    }

    public function test_journal_is_filtered_by_side(): void
    {
        $game = $this->startedGame();
        $this->act($this->friend, $game, ['type' => 'survivor.move', 'survivor' => 'S1', 'to' => 'R3']);

        $forKiller = collect($this->actingAs($this->host)->getJson("/api/game-events?game_id={$game->id}")->assertOk()->json('data'));
        $forSurvivors = collect($this->actingAs($this->friend)->getJson("/api/game-events?game_id={$game->id}")->assertOk()->json('data'));

        $this->assertFalse($forKiller->contains('type', 'survivor.moved'));
        $this->assertTrue($forSurvivors->contains('type', 'survivor.moved'));
    }

    public function test_timer_plays_default_choices_when_it_expires(): void
    {
        Queue::fake();
        $game = $this->startedGame(timer: 60);

        Queue::assertPushed(ExpireTurn::class, fn ($job) => $job->gameId === $game->id && $job->version === 1);
        $this->assertNotNull($game->turn_deadline_at);

        // Trop tôt : rien ne se passe.
        $this->assertFalse(app(GameService::class)->expire($game, 1));

        $this->travel(61)->seconds();
        $this->assertTrue(app(GameService::class)->expire($game, 1));

        $game->refresh();
        $this->assertSame(Phase::SurvivorsDiscover->value, $game->state['phase'], 'Les trois Survivants ont passé et le tour est fini.');
        $this->assertTrue($game->turn_deadline_at->isFuture(), 'Nouveau délai pour la découverte.');

        // Deuxième échéance : la découverte est jouée par défaut, puis c'est au Tueur.
        $this->travel(61)->seconds();
        $this->assertTrue(app(GameService::class)->expire($game->fresh(), 2));
        $this->assertSame(Phase::KillerActions->value, $game->fresh()->state['phase']);

        // Un job périmé (ancienne version) n'a aucun effet.
        $this->travel(61)->seconds();
        $this->assertFalse(app(GameService::class)->expire($game->fresh(), 1));
    }

    public function test_player_page_renders_lobby_then_game(): void
    {
        $game = $this->createGame();

        $this->actingAs($this->host)->get("/play/{$game->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('play/Game')->where('play', null)->has('board.locations', 20));

        $game = $this->startedGame();
        $this->actingAs($this->friend)->get("/play/{$game->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('play.side', 'survivors')->where('play.version', 1));
    }

    public function test_deleting_a_game_removes_its_scoped_roles(): void
    {
        $game = $this->createGame();
        $game->delete();

        $this->assertSame(0, RoleUser::query()->where('game_id', $game->id)->count());
    }
}
