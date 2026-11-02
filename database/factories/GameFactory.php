<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\Map;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Game>
 */
class GameFactory extends Factory
{
    protected $model = Game::class;

    public function definition(): array
    {
        return [
            'name' => 'Partie '.fake()->word(),
            'description' => null,
            'active' => true,
            'join_code' => strtoupper(Str::random(6)),
            'status' => Game::LOBBY,
            'map_id' => Map::factory(),
            'killer_character_id' => null,
            'host_user_id' => User::factory(),
            'seed' => Str::random(32),
            'state' => null,
            'version' => 0,
            'config' => null,
            'turn_timer_seconds' => null,
        ];
    }
}
