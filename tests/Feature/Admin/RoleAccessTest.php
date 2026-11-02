<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function grant(User $user, string $role, ?int $gameId = null): RoleUser
    {
        return RoleUser::query()->create([
            'user_id' => $user->id,
            'role_id' => Role::query()->where('name', $role)->value('id'),
            'game_id' => $gameId,
        ]);
    }

    public function test_global_admin_can_list_roles(): void
    {
        $admin = User::factory()->create();
        $this->grant($admin, Role::ADMIN);

        $this->actingAs($admin)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/roles/Index')
                ->has('roles.data', 5));
    }

    public function test_user_without_role_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('roles.index'))
            ->assertForbidden();
    }

    public function test_admin_scoped_to_a_game_is_not_a_global_admin(): void
    {
        $user = User::factory()->create();
        $this->grant($user, Role::ADMIN, gameId: 42);

        $this->actingAs($user)
            ->get(route('roles.index'))
            ->assertForbidden();
    }

    public function test_inactive_admin_role_grants_nothing(): void
    {
        $admin = User::factory()->create();
        $this->grant($admin, Role::ADMIN);
        Role::query()->where('name', Role::ADMIN)->update(['active' => false]);

        $this->actingAs($admin)
            ->get(route('roles.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_a_role(): void
    {
        $admin = User::factory()->create();
        $this->grant($admin, Role::ADMIN);

        $this->actingAs($admin)
            ->post(route('roles.store'), ['name' => 'game.spectate', 'description' => 'Spectateur', 'active' => true])
            ->assertRedirect();

        $this->assertDatabaseHas('roles', ['name' => 'game.spectate']);
    }

    public function test_admin_role_cannot_be_deleted(): void
    {
        $admin = User::factory()->create();
        $this->grant($admin, Role::ADMIN);
        $adminRole = Role::query()->where('name', Role::ADMIN)->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('roles.destroy', $adminRole))
            ->assertForbidden();
    }

    public function test_admin_cannot_remove_own_global_admin_assignment(): void
    {
        $admin = User::factory()->create();
        $assignment = $this->grant($admin, Role::ADMIN);

        $this->actingAs($admin)
            ->delete(route('role-users.destroy', $assignment))
            ->assertForbidden();
    }

    public function test_game_host_can_view_assignments_of_their_game_only(): void
    {
        $host = User::factory()->create();
        $this->grant($host, Role::GAME_MANAGE, gameId: 7);

        $player = User::factory()->create();
        $inMyGame = $this->grant($player, Role::GAME_PLAY, gameId: 7);
        $inOtherGame = $this->grant($player, Role::GAME_PLAY, gameId: 8);

        $this->assertTrue($host->can('view', $inMyGame));
        $this->assertFalse($host->can('view', $inOtherGame));
        $this->assertFalse($host->can('viewAny', RoleUser::class));
    }

    public function test_api_returns_roles_through_the_resource(): void
    {
        $admin = User::factory()->create();
        $this->grant($admin, Role::ADMIN);

        $this->actingAs($admin)
            ->getJson('/api/roles')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'description', 'active']], 'meta']);
    }

    public function test_api_is_forbidden_without_role(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/roles')
            ->assertForbidden();
    }
}
