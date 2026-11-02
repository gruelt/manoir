<?php

namespace Database\Factories;

use App\Models\Map;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Map>
 */
class MapFactory extends Factory
{
    protected $model = Map::class;

    public function definition(): array
    {
        return [
            'name' => 'Manoir '.fake()->unique()->word(),
            'code' => fake()->unique()->slug(2),
            'description' => fake()->sentence(),
            'active' => false,
            'width' => 1000,
            'height' => 700,
        ];
    }
}
