<?php

namespace Database\Factories;

use App\Models\Film;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Rating>
 */
class RatingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'film_id' => Film::query()->inRandomOrder()->value('id') ?? Film::factory(),
            'user_id' => User::query()->inRandomOrder()->value('id') ?? User::factory(),
            'ball' => fake()->numberBetween(1, 10),
            'created_at' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}
