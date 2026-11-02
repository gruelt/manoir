<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_every_configured_entry(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        RoleUser::query()->create([
            'user_id' => $admin->id,
            'role_id' => Role::query()->where('name', Role::ADMIN)->value('id'),
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('adminMenu', count(config('admin_menu')))
                ->where('adminMenu.0.href', route('roles.index', absolute: false)));
    }

    public function test_regular_user_has_an_empty_admin_menu(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->has('adminMenu', 0));
    }

    public function test_every_menu_entry_points_to_an_existing_route_and_policy(): void
    {
        foreach (config('admin_menu') as $entry) {
            $this->assertTrue(Route::has($entry['route']), "Route manquante : {$entry['route']}");
            $this->assertNotNull(Gate::getPolicyFor($entry['model']), "Policy manquante : {$entry['model']}");
        }
    }
}
