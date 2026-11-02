<?php

namespace Tests\Feature\Game;

use App\Models\Card;
use App\Models\Game;
use App\Models\KillerCharacter;
use App\Models\Map;
use App\Models\SurvivorCharacter;
use App\Models\User;
use App\Services\GameSetupBuilder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MapSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentAndCharactersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, MapSeeder::class, ContentSeeder::class]);
    }

    public function test_content_seeder_fills_the_catalogue_and_is_idempotent(): void
    {
        $this->seed(ContentSeeder::class);

        $this->assertSame(3, KillerCharacter::query()->count());
        $this->assertSame(5, SurvivorCharacter::query()->count());
        $this->assertSame(2, Card::query()->where('code', 'veilleur.rage-froide')->value('unlock_level'));
        $this->assertSame(4, Card::query()->where('deck', 'start')->count());
        $this->assertNull(SurvivorCharacter::query()->where('code', 'odile')->value('inventory_size'));
    }

    public function test_setup_builder_uses_the_catalogue(): void
    {
        $game = Game::factory()->create([
            'map_id' => Map::query()->where('code', 'hautes-brumes')->value('id'),
            'killer_character_id' => KillerCharacter::query()->where('code', 'taxidermiste')->value('id'),
        ]);

        $setup = GameSetupBuilder::for($game, ['S1' => 'ines', 'S2' => 'hugo', 'S3' => 'bastien']);

        $this->assertSame(['character' => 'ines', 'ability' => 'secret_passages'], $setup['survivors']['S1']);
        $this->assertSame('start.petards-de-fete', $setup['starting_items']['S2'][0]['code']);
        $this->assertSame(5, $setup['killer']['strength']);
        $this->assertContains('taxidermiste.clous', $setup['killer']['deck']);
        $this->assertSame(['taxidermiste.trophees', 'taxidermiste.pas-feutres'], $setup['killer']['locked'][2]);
        $keys = fn ($deck) => count(array_filter($deck, fn ($c) => $c['effect'] === 'key'));
        $this->assertSame(5, $keys($setup['search_deck']) + $keys($setup['discover_deck']));
    }

    public function test_players_pick_distinct_characters_and_the_game_uses_them(): void
    {
        $host = User::factory()->create();
        $friend = User::factory()->create();
        $map = Map::query()->where('code', 'hautes-brumes')->firstOrFail();

        $this->actingAs($host)->post('/play', ['name' => 'Soirée', 'map_id' => $map->id]);
        $game = Game::query()->latest('id')->firstOrFail();
        $this->actingAs($friend)->post('/admin/game-players', ['join_code' => $game->join_code]);
        $hostPlayer = $game->players()->where('user_id', $host->id)->firstOrFail();
        $friendPlayer = $game->players()->where('user_id', $friend->id)->firstOrFail();
        $dame = KillerCharacter::query()->where('code', 'dame-grise')->value('id');

        $this->actingAs($host)->putJson("/api/game-players/{$hostPlayer->id}", ['side' => 'killer', 'killer_character_id' => $dame, 'ready' => true])->assertOk();
        $this->assertSame($dame, $game->fresh()->killer_character_id);

        $this->actingAs($friend)->putJson("/api/game-players/{$friendPlayer->id}", [
            'side' => 'survivors', 'survivor_slots' => ['S1', 'S2', 'S3'],
            'characters' => ['S1' => 'odile', 'S2' => 'odile', 'S3' => 'hugo'],
        ])->assertStatus(422)->assertJsonPath('reason', 'character_taken');

        $this->actingAs($friend)->putJson("/api/game-players/{$friendPlayer->id}", [
            'side' => 'survivors', 'survivor_slots' => ['S1', 'S2', 'S3'],
            'characters' => ['S1' => 'odile', 'S2' => 'capucine', 'S3' => 'hugo'], 'ready' => true,
        ])->assertOk();

        $this->actingAs($host)->postJson("/api/games/{$game->id}/start")->assertOk();

        $state = $game->fresh()->state;
        $this->assertSame('capucine', $state['survivors']['S2']['character']);
        $this->assertSame('unsensed', $state['survivors']['S2']['ability']);
        $this->assertSame(['start.trousseau-de-sels'], $state['survivors']['S1']['items']);
        $this->assertSame(5, $state['killer']['strength']);
        $this->assertArrayHasKey('dame-grise.traversee', $state['killerCards']);
    }
}
