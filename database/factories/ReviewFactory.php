<?php

namespace Database\Factories;

use App\Models\Film;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Review>
 */
class ReviewFactory extends Factory
{
    private const MESSAGES = [
        'Отличный фильм, пересматривал несколько раз!',
        'Сюжет затянут, но актёры играют великолепно.',
        'Не понравилось, ожидал большего.',
        'Шикарная музыка и операторская работа.',
        'Классика, которую должен посмотреть каждый.',
        'Концовка неожиданная, рекомендую.',
        'Смотрели всей семьёй, всем понравилось.',
        'Слабовато, на один раз.',
        'Один из лучших фильмов, что я видел.',
        'Хорошее кино на вечер.',
    ];

    public function definition(): array
    {
        return [
            'film_id' => Film::query()->inRandomOrder()->value('id') ?? Film::factory(),
            'user_id' => User::query()->inRandomOrder()->value('id') ?? User::factory(),
            'message' => fake()->randomElement(self::MESSAGES),
            'is_approved' => fake()->boolean(60) ? 1 : 0,
            'created_at' => fake()->dateTimeBetween('-1 year'),
        ];
    }
}
