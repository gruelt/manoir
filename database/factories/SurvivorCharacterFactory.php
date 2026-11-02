<?php

namespace Database\Factories;

use App\Models\SurvivorCharacter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurvivorCharacter>
 */
class SurvivorCharacterFactory extends Factory
{
    protected $model = SurvivorCharacter::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->firstName(),
            'code' => fake()->unique()->slug(1),
            'description' => fake()->sentence(),
            'active' => true,
            'ability_code' => null,
            'ability_description' => null,
            'inventory_size' => 3,
            'starting_items' => [],
        ];
    }
}
