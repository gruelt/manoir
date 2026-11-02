<?php

namespace Database\Factories;

use App\Models\KillerCharacter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KillerCharacter>
 */
class KillerCharacterFactory extends Factory
{
    protected $model = KillerCharacter::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->firstName(),
            'code' => fake()->unique()->slug(1),
            'description' => fake()->sentence(),
            'active' => true,
            'base_strength' => 5,
            'stealth_steps' => null,
            'levels' => [['level' => 2, 'description' => 'Force +1']],
        ];
    }
}
