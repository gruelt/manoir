<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\Map;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        return [
            'map_id' => Map::factory(),
            'code' => strtoupper(fake()->unique()->bothify('?#')),
            'name' => fake()->words(2, true),
            'description' => null,
            'active' => true,
            'zone' => fake()->randomElement(['red', 'blue', 'green']),
            'is_item_location' => false,
            'is_radio' => false,
            'exit_type' => null,
            'x' => fake()->numberBetween(50, 950),
            'y' => fake()->numberBetween(50, 650),
        ];
    }
}
