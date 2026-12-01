<?php

namespace Database\Seeders;

use App\Models\Film;
use App\Models\Rating;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Тестовые пользователи, отзывы и оценки.
 * Нужны фильмы (FilmSeeder). Запуск отдельно:
 * php artisan db:seed --class=UserReviewRatingSeeder
 */
class UserReviewRatingSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::factory()->count(25)->create();
        $films = Film::pluck('id');

        if ($films->isEmpty()) {
            return;
        }

        foreach ($users as $user) {
            // каждый пользователь оценил несколько разных фильмов
            foreach ($films->random(min(rand(2, 8), $films->count())) as $filmId) {
                Rating::factory()->create(['user_id' => $user->id, 'film_id' => $filmId]);
            }

            // и оставил пару отзывов
            foreach ($films->random(min(rand(0, 3), $films->count())) as $filmId) {
                Review::factory()->create(['user_id' => $user->id, 'film_id' => $filmId]);
            }
        }

        // несколько пользователей удалены — для проверки восстановления
        $users->random(3)->each->delete();
    }
}
