<?php

namespace Database\Factories;

use App\Models\Card;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Card>
 */
class CardFactory extends Factory
{
    protected $model = Card::class;

    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(2, true)),
            'code' => fake()->unique()->slug(2),
            'description' => fake()->sentence(),
            'active' => true,
            'deck' => 'search',
            'speed' => null,
            'cost' => 0,
            'noisy' => false,
            'permanent' => false,
            'unlock_level' => null,
            'effect_code' => null,
            'params' => null,
            'copies' => 1,
            'killer_character_id' => null,
        ];
    }
}
