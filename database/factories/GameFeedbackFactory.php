<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\GameFeedback;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GameFeedback>
 */
class GameFeedbackFactory extends Factory
{
    protected $model = GameFeedback::class;

    public function definition(): array
    {
        return [
            'game_id' => Game::factory(),
            'user_id' => User::factory(),
            'side' => fake()->randomElement(['killer', 'survivors']),
            'rating' => fake()->numberBetween(1, 5),
            'balance' => fake()->randomElement(GameFeedback::BALANCES),
            'comment' => fake()->optional()->sentence(),
        ];
    }
}
