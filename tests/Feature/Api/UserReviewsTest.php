<?php

use App\Models\Film;
use App\Models\Review;

/**
 * GET/POST /api/v1/users/{user-id}/reviews, DELETE /api/v1/users/{user-id}/reviews/{id}
 */
beforeEach(function () {
    [$this->user, $this->headers] = userWithToken();
    $this->film = Film::factory()->create(['name' => 'Black Mirror']);
});

// ---------- POST ----------

test('добавление отзыва: 201, отзыв на модерации', function () {
    $response = assertJsonResponse($this->postJson("/api/v1/users/{$this->user->id}/reviews", [
        'film_id' => $this->film->id,
        'message' => 'Very Good!',
    ], $this->headers), 201);

    $review = Review::firstOrFail();

    $response->assertExactJson([
        'id' => $review->id,
        'film' => ['id' => $this->film->id, 'name' => 'Black Mirror'],
        'message' => 'Very Good!',
        'is_approved' => 0,
        'created_at' => $response->json('created_at'),
    ]);
    expect($response->json('created_at'))->toMatch(ISO_DATE_REGEX)
        ->and($review->user_id)->toBe($this->user->id);
});

test('добавление отзыва: ошибки валидации — 422', function (array $body, string $field) {
    $body = array_merge(['film_id' => $this->film->id, 'message' => 'Very Good!'], $body);

    assertJsonResponse($this->postJson("/api/v1/users/{$this->user->id}/reviews", $body, $this->headers), 422)
        ->assertJsonValidationErrors($field);
})->with([
    'нет фильма' => [['film_id' => null], 'film_id'],
    'несуществующий фильм' => [['film_id' => 9999], 'film_id'],
    'нет текста' => [['message' => ''], 'message'],
    'текст короче 4' => [['message' => 'abc'], 'message'],
    'текст длиннее 1024' => [['message' => str_repeat('a', 1025)], 'message'],
]);

test('добавление отзыва к удалённому фильму — 422', function () {
    $this->film->delete();

    $this->postJson("/api/v1/users/{$this->user->id}/reviews", [
        'film_id' => $this->film->id, 'message' => 'Very Good!',
    ], $this->headers)->assertUnprocessable()->assertJsonValidationErrors('film_id');
});

test('добавление отзыва от имени другого пользователя — 403', function () {
    $other = createUser();

    $this->postJson("/api/v1/users/{$other->id}/reviews", [
        'film_id' => $this->film->id, 'message' => 'Very Good!',
    ], $this->headers)->assertForbidden();

    expect(Review::count())->toBe(0);
});

test('добавление отзыва несуществующему пользователю — 404', function () {
    assertJsonResponse($this->postJson('/api/v1/users/9999/reviews', [
        'film_id' => $this->film->id, 'message' => 'Very Good!',
    ], $this->headers), 404)->assertExactJson(['message' => 'User not found']);
});

test('добавление отзыва без токена — 401', function () {
    $this->postJson("/api/v1/users/{$this->user->id}/reviews", [
        'film_id' => $this->film->id, 'message' => 'Very Good!',
    ])->assertUnauthorized();
});

// ---------- GET ----------

test('список отзывов пользователя (одобренные и на модерации)', function () {
    $other = createUser();
    $approved = Review::factory()->create([
        'user_id' => $this->user->id, 'film_id' => $this->film->id,
        'is_approved' => 1, 'created_at' => now()->subDay(),
    ]);
    $pending = Review::factory()->create([
        'user_id' => $this->user->id, 'film_id' => $this->film->id,
        'is_approved' => 0, 'created_at' => now(),
    ]);
    Review::factory()->create(['user_id' => $other->id, 'film_id' => $this->film->id]);

    $response = assertJsonResponse($this->getJson("/api/v1/users/{$this->user->id}/reviews", $this->headers), 200);

    $response->assertJsonCount(2, 'reviews')
        ->assertJsonPath('reviews.0.id', $pending->id)
        ->assertJsonPath('reviews.0.is_approved', 0)
        ->assertJsonPath('reviews.0.film', ['id' => $this->film->id, 'name' => 'Black Mirror'])
        ->assertJsonPath('reviews.1.id', $approved->id)
        ->assertJsonPath('reviews.1.is_approved', 1);
});

test('список отзывов: неверный user-id — 404 User not found', function () {
    assertJsonResponse($this->getJson('/api/v1/users/9999/reviews', $this->headers), 404)
        ->assertExactJson(['message' => 'User not found']);
});

test('список отзывов другого пользователя — 403', function () {
    $other = createUser();

    $this->getJson("/api/v1/users/{$other->id}/reviews", $this->headers)->assertForbidden();
});

// ---------- DELETE ----------

test('удаление своего отзыва: 204 и мягкое удаление', function () {
    $review = Review::factory()->create(['user_id' => $this->user->id, 'film_id' => $this->film->id]);

    $response = $this->deleteJson("/api/v1/users/{$this->user->id}/reviews/{$review->id}", [], $this->headers);

    $response->assertNoContent();
    expect($response->getContent())->toBe('')
        ->and(Review::find($review->id))->toBeNull()
        ->and(Review::withTrashed()->find($review->id))->not->toBeNull();
});

test('удаление: неверный id отзыва — 404 Review not found', function () {
    assertJsonResponse($this->deleteJson("/api/v1/users/{$this->user->id}/reviews/9999", [], $this->headers), 404)
        ->assertExactJson(['message' => 'Review not found']);
});

test('удаление чужого отзыва через свой user-id — 404 Review not found', function () {
    $other = createUser();
    $review = Review::factory()->create(['user_id' => $other->id, 'film_id' => $this->film->id]);

    $this->deleteJson("/api/v1/users/{$this->user->id}/reviews/{$review->id}", [], $this->headers)
        ->assertNotFound()
        ->assertExactJson(['message' => 'Review not found']);

    expect(Review::find($review->id))->not->toBeNull();
});

test('удаление: неверный user-id — 404 User not found', function () {
    $this->deleteJson('/api/v1/users/9999/reviews/1', [], $this->headers)
        ->assertNotFound()
        ->assertExactJson(['message' => 'User not found']);
});

test('удаление отзыва без токена — 401', function () {
    $this->deleteJson("/api/v1/users/{$this->user->id}/reviews/1")->assertUnauthorized();
});
