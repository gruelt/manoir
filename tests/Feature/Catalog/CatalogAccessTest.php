<?php

namespace Tests\Feature\Catalog;

use App\Models\Card;
use App\Models\KillerCharacter;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogAccessTest extends TestCase
{
    use RefreshDatabase;

    /** Index web de chaque modèle du catalogue. */
    private const INDEXES = ['maps.index', 'locations.index', 'location-links.index', 'killer-characters.index', 'survivor-characters.index', 'cards.index'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function userWith(?string $role, ?int $gameId = null): User
    {
        $user = User::factory()->create();

        if ($role) {
            RoleUser::query()->create([
                'user_id' => $user->id,
                'role_id' => Role::query()->where('name', $role)->value('id'),
                'game_id' => $gameId,
            ]);
        }

        return $user;
    }

    public function test_content_manager_can_open_every_catalogue_index(): void
    {
        $editor = $this->userWith(Role::CONTENT_MANAGE);

        foreach (self::INDEXES as $route) {
            $this->actingAs($editor)->get(route($route))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component('admin/crud/Index')->has('meta.fields'));
        }
    }

    public function test_admin_can_open_the_catalogue_too(): void
    {
        $this->actingAs($this->userWith(Role::ADMIN))->get(route('cards.index'))->assertOk();
    }

    public function test_plain_users_and_scoped_roles_are_forbidden(): void
    {
        foreach ([$this->userWith(null), $this->userWith(Role::CONTENT_MANAGE, gameId: 3)] as $user) {
            foreach (self::INDEXES as $route) {
                $this->actingAs($user)->get(route($route))->assertForbidden();
            }
            $this->actingAs($user)->getJson('/api/cards')->assertForbidden();
        }
    }

    public function test_content_manager_does_not_see_role_admin(): void
    {
        $this->actingAs($this->userWith(Role::CONTENT_MANAGE))
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('adminMenu', 6)
                ->where('adminMenu.0.title', 'Plateaux'));
    }

    public function test_card_crud_through_the_web_controller(): void
    {
        $editor = $this->userWith(Role::CONTENT_MANAGE);
        $killer = KillerCharacter::factory()->create();

        $this->actingAs($editor)->post(route('cards.store'), [
            'name' => 'Lanterne sourde',
            'code' => 'item.lanterne',
            'deck' => 'search',
            'cost' => 0,
            'copies' => 2,
        ])->assertRedirect();

        $card = Card::query()->where('code', 'item.lanterne')->firstOrFail();
        $this->assertFalse($card->noisy); // valeur par défaut de la base
        $this->assertTrue($card->active);

        // Une carte de compétence doit appartenir à un tueur.
        $this->actingAs($editor)->post(route('cards.store'), [
            'name' => 'Hurlement',
            'code' => 'skill.hurlement',
            'deck' => 'skill',
            'cost' => 1,
            'copies' => 1,
        ])->assertSessionHasErrors('killer_character_id');

        $this->actingAs($editor)->put(route('cards.update', $card), [
            'name' => 'Lanterne sourde',
            'code' => 'item.lanterne',
            'deck' => 'skill',
            'killer_character_id' => $killer->id,
            'speed' => 'fast',
            'cost' => 1,
            'copies' => 1,
            'params' => ['range' => 2],
        ])->assertRedirect(route('cards.show', $card));

        $this->assertSame(['range' => 2], $card->fresh()->params);

        $this->actingAs($editor)->delete(route('cards.destroy', $card))->assertRedirect(route('cards.index'));
        $this->assertModelMissing($card);
    }

    public function test_api_uses_resources(): void
    {
        $editor = $this->userWith(Role::CONTENT_MANAGE);
        KillerCharacter::factory()->count(2)->create();

        $this->actingAs($editor)->getJson('/api/killer-characters')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'code', 'base_strength', 'levels', 'active']], 'meta']);
    }
}
