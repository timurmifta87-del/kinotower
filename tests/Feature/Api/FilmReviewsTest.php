<?php

use App\Models\Film;
use App\Models\Review;

/**
 * GET /api/v1/films/{film-id}/reviews
 */

test('возвращает только одобренные отзывы к фильму', function () {
    $film = Film::factory()->create();
    $otherFilm = Film::factory()->create();
    $user = createUser(['fio' => 'Иванов Иван']);

    $old = Review::factory()->create([
        'film_id' => $film->id, 'user_id' => $user->id, 'is_approved' => 1,
        'message' => 'Хорошо', 'created_at' => now()->subDay(),
    ]);
    $new = Review::factory()->create([
        'film_id' => $film->id, 'user_id' => $user->id, 'is_approved' => 1,
        'message' => 'Отлично', 'created_at' => now(),
    ]);
    Review::factory()->create(['film_id' => $film->id, 'user_id' => $user->id, 'is_approved' => 0]);
    Review::factory()->create(['film_id' => $otherFilm->id, 'user_id' => $user->id, 'is_approved' => 1]);
    Review::factory()->create(['film_id' => $film->id, 'user_id' => $user->id, 'is_approved' => 1])->delete();

    $response = assertJsonResponse($this->getJson("/api/v1/films/{$film->id}/reviews"), 200);

    $response->assertJsonCount(2, 'reviews')
        ->assertJsonPath('reviews.0.id', $new->id) // сначала новые
        ->assertJsonPath('reviews.0.user', ['id' => $user->id, 'fio' => 'Иванов Иван'])
        ->assertJsonPath('reviews.0.message', 'Отлично')
        ->assertJsonPath('reviews.1.id', $old->id);

    expect($response->json('reviews.0.created_at'))->toMatch(ISO_DATE_REGEX)
        ->and(array_keys($response->json('reviews.0')))->toBe(['id', 'user', 'message', 'created_at']);
});

test('фильм без отзывов — пустой массив', function () {
    $film = Film::factory()->create();

    $this->getJson("/api/v1/films/{$film->id}/reviews")
        ->assertOk()
        ->assertExactJson(['reviews' => []]);
});

test('неверный film-id — 404 Film not found', function () {
    assertJsonResponse($this->getJson('/api/v1/films/9999/reviews'), 404)
        ->assertExactJson(['message' => 'Film not found']);
});
