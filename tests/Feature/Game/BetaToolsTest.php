<?php

namespace Tests\Feature\Game;

use App\Models\Game;
use App\Models\GameFeedback;
use App\Models\GamePlayer;
use App\Models\KillerCharacter;
use App\Models\Map;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MapSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BetaToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, MapSeeder::class, ContentSeeder::class]);
    }

    private function finishedGameWith(User $player, string $side = 'survivors', string $winner = 'killer'): Game
    {
        $game = Game::factory()->create([
            'map_id' => Map::query()->where('code', 'hautes-brumes')->value('id'),
            'killer_character_id' => KillerCharacter::query()->where('code', 'veilleur')->value('id'),
            'status' => Game::FINISHED,
            'winner_side' => $winner,
            'win_reason' => $winner === 'killer' ? 'survivor_eliminated' : 'rescued',
            'state' => ['round' => 9],
            'started_at' => now()->subMinutes(40),
            'finished_at' => now(),
        ]);
        GamePlayer::query()->create(['game_id' => $game->id, 'user_id' => $player->id, 'side' => $side, 'ready' => true]);
        RoleUser::query()->create(['user_id' => $player->id, 'role_id' => Role::query()->where('name', Role::GAME_VIEW)->value('id'), 'game_id' => $game->id]);

        return $game;
    }

    public function test_a_player_leaves_one_feedback_per_finished_game(): void
    {
        $player = User::factory()->create();
        $game = $this->finishedGameWith($player);

        $this->actingAs($player)->postJson('/api/game-feedbacks', ['game_id' => $game->id, 'rating' => 4, 'balance' => 'killer_too_strong'])->assertCreated();
        $this->actingAs($player)->postJson('/api/game-feedbacks', ['game_id' => $game->id, 'rating' => 5, 'balance' => 'balanced', 'comment' => 'Tendu !'])->assertCreated();

        $this->assertSame(1, GameFeedback::query()->count(), 'Le second avis remplace le premier.');
        $this->assertSame('survivors', GameFeedback::query()->value('side'));
        $this->assertSame(5, GameFeedback::query()->value('rating'));
    }

    public function test_feedback_requires_a_finished_game_the_user_played(): void
    {
        $player = User::factory()->create();
        $game = $this->finishedGameWith($player);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->postJson('/api/game-feedbacks', ['game_id' => $game->id, 'rating' => 3, 'balance' => 'balanced'])->assertForbidden();

        $game->update(['status' => Game::PLAYING]);
        $this->actingAs($player)->postJson('/api/game-feedbacks', ['game_id' => $game->id, 'rating' => 3, 'balance' => 'balanced'])
            ->assertStatus(422)->assertJsonPath('reason', 'not_finished');
    }

    public function test_admin_sees_balance_statistics(): void
    {
        $admin = User::factory()->create();
        RoleUser::query()->create(['user_id' => $admin->id, 'role_id' => Role::query()->where('name', Role::ADMIN)->value('id')]);

        foreach ([['killer', 'killer_too_strong'], ['killer', 'balanced'], ['survivors', 'balanced']] as [$winner, $vote]) {
            $player = User::factory()->create();
            $game = $this->finishedGameWith($player, winner: $winner);
            GameFeedback::query()->create(['game_id' => $game->id, 'user_id' => $player->id, 'side' => 'survivors', 'rating' => 4, 'balance' => $vote]);
        }

        $this->actingAs($admin)->get('/admin/stats')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('admin/Stats')
            ->where('stats.total', 3)
            ->where('stats.by_killer.0.killer', 'Le Veilleur de nuit')
            ->where('stats.by_killer.0.killer_win_rate', 67)
            ->where('stats.by_killer.0.avg_rounds', 9)
            ->where('stats.by_killer.0.balance.balanced', 2));

        $this->actingAs(User::factory()->create())->get('/admin/stats')->assertForbidden();
    }

    public function test_rules_page_lists_the_characters(): void
    {
        $this->actingAs(User::factory()->create())->get('/play/rules')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('play/Rules')->has('survivors', 5)->has('killers', 3));
    }
}
