<?php

namespace Tests\Feature\Catalog;

use App\Models\Map;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use Database\Seeders\MapSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MapLayoutTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, MapSeeder::class]);

        $this->editor = User::factory()->create();
        RoleUser::query()->create([
            'user_id' => $this->editor->id,
            'role_id' => Role::query()->where('name', Role::CONTENT_MANAGE)->value('id'),
        ]);
    }

    private function manor(): Map
    {
        return Map::query()->where('code', 'hautes-brumes')->firstOrFail();
    }

    /** @return array{locations: list<array<string, mixed>>, links: list<array<string, string>>} */
    private function payloadFromFile(): array
    {
        $data = require database_path('data/maps/hautes-brumes.php');

        return ['locations' => $data['locations'], 'links' => $data['links']];
    }

    public function test_seeder_imports_the_manor_as_an_active_map(): void
    {
        $map = $this->manor();

        $this->assertTrue($map->active);
        $this->assertSame(20, $map->locations()->count());
        $this->assertSame(30, $map->links()->count());
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(MapSeeder::class);

        $this->assertSame(1, Map::query()->count());
        $this->assertSame(20, $this->manor()->locations()->count());
    }

    public function test_editor_page_receives_the_layout(): void
    {
        $this->actingAs($this->editor)->get(route('maps.editor', $this->manor()))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/maps/Editor')
                ->has('locations', 20)
                ->has('links', 30)
                ->has('urls.save'));
    }

    public function test_validate_endpoint_reports_problems_without_saving(): void
    {
        $payload = $this->payloadFromFile();
        $payload['links'] = array_values(array_filter($payload['links'], fn ($k) => $k['to'] !== 'G6'));

        $errors = $this->actingAs($this->editor)
            ->postJson(route('api.maps.layout.validate', $this->manor()), $payload)
            ->assertOk()
            ->json('board_errors');

        $this->assertContains('Lieu G6 : aucune liaison.', $errors);

        $this->assertSame(30, $this->manor()->links()->count());
    }

    public function test_an_active_map_must_stay_valid(): void
    {
        $payload = $this->payloadFromFile();
        $payload['locations'] = array_map(fn ($l) => [...$l, 'is_radio' => false], $payload['locations']);

        $this->actingAs($this->editor)
            ->putJson(route('api.maps.layout.update', $this->manor()), $payload)
            ->assertStatus(422)
            ->assertJsonPath('board_errors.0', 'Il faut exactement une radio (trouvé : aucune).');
    }

    public function test_save_renames_moves_adds_and_removes(): void
    {
        $map = $this->manor();
        $map->update(['active' => false]); // brouillon
        $ids = $map->locations()->pluck('id', 'code');

        $payload = $this->payloadFromFile();
        $payload['locations'] = array_map(function ($l) use ($ids) {
            $l['id'] = $ids[$l['code']];
            if ($l['code'] === 'B6') {
                $l['code'] = 'B9';      // renommage
                $l['x'] = 600;          // déplacement
            }

            return $l;
        }, $payload['locations']);
        $payload['links'] = array_map(fn ($k) => [
            ...$k,
            'from' => $k['from'] === 'B6' ? 'B9' : $k['from'],
            'to' => $k['to'] === 'B6' ? 'B9' : $k['to'],
        ], $payload['links']);

        // Nouveau lieu relié à la cuisine, et suppression de la chapelle.
        $payload['locations'][] = ['code' => 'G8', 'name' => 'Glacière', 'zone' => 'green', 'is_item_location' => true, 'is_radio' => false, 'exit_type' => null, 'x' => 820, 'y' => 650];
        $payload['links'][] = ['from' => 'G1', 'to' => 'G8', 'type' => 'door'];
        $payload['locations'] = array_values(array_filter($payload['locations'], fn ($l) => $l['code'] !== 'R6'));
        $payload['links'] = array_values(array_filter($payload['links'], fn ($k) => $k['from'] !== 'R6' && $k['to'] !== 'R6'));

        $response = $this->actingAs($this->editor)
            ->putJson(route('api.maps.layout.update', $map), $payload)
            ->assertOk()
            ->assertJsonPath('board_errors', []);

        $this->assertSame($ids['B6'], $response->json('location_ids.B9')); // même lieu, renommé
        $this->assertDatabaseHas('locations', ['id' => $ids['B6'], 'code' => 'B9', 'x' => 600]);
        $this->assertDatabaseMissing('locations', ['map_id' => $map->id, 'code' => 'R6']);
        $this->assertDatabaseHas('locations', ['map_id' => $map->id, 'code' => 'G8']);
        $this->assertSame(20, $map->locations()->count());
        $this->assertSame(28, $map->links()->count()); // 30 - 3 (liaisons de la chapelle) + 1 (glacière)
    }

    public function test_activating_an_invalid_map_is_refused(): void
    {
        $map = Map::factory()->create(['active' => false]);

        $this->actingAs($this->editor)
            ->put(route('maps.update', $map), ['active' => true])
            ->assertSessionHasErrors('active');

        $this->assertFalse($map->fresh()->active);
    }

    public function test_export_round_trips(): void
    {
        $content = $this->actingAs($this->editor)
            ->get(route('maps.export', $this->manor()))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="hautes-brumes.php"')
            ->getContent();

        $file = tempnam(sys_get_temp_dir(), 'map');
        file_put_contents($file, $content);
        $data = require $file;
        unlink($file);

        $this->assertCount(20, $data['locations']);
        $this->assertCount(30, $data['links']);
        $this->assertSame('hautes-brumes', $data['map']['code']);
    }

    public function test_players_cannot_open_the_editor(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('maps.editor', $this->manor()))
            ->assertForbidden();
    }
}
