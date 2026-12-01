<?php

use App\Models\Film;
use App\Models\Rating;

/**
 * GET/POST /api/v1/users/{user-id}/ratings, DELETE /api/v1/users/{user-id}/ratings/{id}
 */
beforeEach(function () {
    [$this->user, $this->headers] = userWithToken();
    $this->film = Film::factory()->create(['name' => 'Black Mirror']);
});

// ---------- POST ----------

test('добавление оценки: 201', function () {
    $response = assertJsonResponse($this->postJson("/api/v1/users/{$this->user->id}/ratings", [
        'film_id' => $this->film->id,
        'ball' => 5,
    ], $this->headers), 201);

    $rating = Rating::firstOrFail();

    $response->assertExactJson([
        'id' => $rating->id,
        'film' => ['id' => $this->film->id, 'name' => 'Black Mirror'],
        'score' => 5,
        'created_at' => $response->json('created_at'),
    ]);
    expect($response->json('created_at'))->toMatch(ISO_DATE_REGEX)
        ->and($rating->user_id)->toBe($this->user->id)
        ->and($rating->ball)->toBe(5);
});

test('повторная оценка того же фильма — 401 Score exist', function () {
    Rating::factory()->create(['user_id' => $this->user->id, 'film_id' => $this->film->id, 'ball' => 3]);

    assertJsonResponse($this->postJson("/api/v1/users/{$this->user->id}/ratings", [
        'film_id' => $this->film->id,
        'ball' => 5,
    ], $this->headers), 401)->assertExactJson(['status' => 'invalid', 'message' => 'Score exist']);

    expect(Rating::count())->toBe(1);
});

test('оценка фильма, который оценил другой пользователь, — можно', function () {
    Rating::factory()->create(['user_id' => createUser()->id, 'film_id' => $this->film->id]);

    $this->postJson("/api/v1/users/{$this->user->id}/ratings", [
        'film_id' => $this->film->id, 'ball' => 4,
    ], $this->headers)->assertCreated();
});

test('добавление оценки: ошибки валидации — 422', function (array $body, string $field) {
    $body = array_merge(['film_id' => $this->film->id, 'ball' => 5], $body);

    assertJsonResponse($this->postJson("/api/v1/users/{$this->user->id}/ratings", $body, $this->headers), 422)
        ->assertJsonValidationErrors($field);
})->with([
    'нет фильма' => [['film_id' => null], 'film_id'],
    'несуществующий фильм' => [['film_id' => 9999], 'film_id'],
    'нет оценки' => [['ball' => null], 'ball'],
    'оценка меньше 1' => [['ball' => 0], 'ball'],
    'оценка больше 5' => [['ball' => 6], 'ball'],
    'оценка не число' => [['ball' => 'пять'], 'ball'],
]);

test('добавление оценки от имени другого пользователя — 403', function () {
    $this->postJson('/api/v1/users/' . createUser()->id . '/ratings', [
        'film_id' => $this->film->id, 'ball' => 5,
    ], $this->headers)->assertForbidden();
});

test('добавление оценки несуществующему пользователю — 404', function () {
    $this->postJson('/api/v1/users/9999/ratings', ['film_id' => $this->film->id, 'ball' => 5], $this->headers)
        ->assertNotFound()
        ->assertExactJson(['message' => 'User not found']);
});

test('добавление оценки без токена — 401', function () {
    $this->postJson("/api/v1/users/{$this->user->id}/ratings", ['film_id' => $this->film->id, 'ball' => 5])
        ->assertUnauthorized();
});

// ---------- GET ----------

test('список оценок пользователя', function () {
    $film2 = Film::factory()->create(['name' => 'Матрица']);
    $first = Rating::factory()->create([
        'user_id' => $this->user->id, 'film_id' => $this->film->id, 'ball' => 5, 'created_at' => now()->subDay(),
    ]);
    $second = Rating::factory()->create([
        'user_id' => $this->user->id, 'film_id' => $film2->id, 'ball' => 2, 'created_at' => now(),
    ]);
    Rating::factory()->create(['user_id' => createUser()->id, 'film_id' => $this->film->id]);

    $response = assertJsonResponse($this->getJson("/api/v1/users/{$this->user->id}/ratings", $this->headers), 200);

    $response->assertJsonCount(2, 'ratings')
        ->assertJsonPath('ratings.0.id', $second->id)
        ->assertJsonPath('ratings.0.score', 2)
        ->assertJsonPath('ratings.0.film', ['id' => $film2->id, 'name' => 'Матрица'])
        ->assertJsonPath('ratings.1.id', $first->id)
        ->assertJsonPath('ratings.1.score', 5);

    expect(array_keys($response->json('ratings.0')))->toBe(['id', 'film', 'score', 'created_at']);
});

test('список оценок: неверный user-id — 404 User not found', function () {
    assertJsonResponse($this->getJson('/api/v1/users/9999/ratings', $this->headers), 404)
        ->assertExactJson(['message' => 'User not found']);
});

test('список оценок другого пользователя — 403', function () {
    $this->getJson('/api/v1/users/' . createUser()->id . '/ratings', $this->headers)->assertForbidden();
});

// ---------- DELETE ----------

test('удаление своей оценки: 204', function () {
    $rating = Rating::factory()->create(['user_id' => $this->user->id, 'film_id' => $this->film->id]);

    $response = $this->deleteJson("/api/v1/users/{$this->user->id}/ratings/{$rating->id}", [], $this->headers);

    $response->assertNoContent();
    expect($response->getContent())->toBe('')
        ->and(Rating::find($rating->id))->toBeNull();
});

test('после удаления оценки фильм можно оценить снова', function () {
    $rating = Rating::factory()->create(['user_id' => $this->user->id, 'film_id' => $this->film->id]);
    $this->deleteJson("/api/v1/users/{$this->user->id}/ratings/{$rating->id}", [], $this->headers);

    $this->postJson("/api/v1/users/{$this->user->id}/ratings", [
        'film_id' => $this->film->id, 'ball' => 1,
    ], $this->headers)->assertCreated();
});

test('удаление: неверный id оценки — 404 Rating not found', function () {
    assertJsonResponse($this->deleteJson("/api/v1/users/{$this->user->id}/ratings/9999", [], $this->headers), 404)
        ->assertExactJson(['message' => 'Rating not found']);
});

test('удаление чужой оценки через свой user-id — 404 Rating not found', function () {
    $rating = Rating::factory()->create(['user_id' => createUser()->id, 'film_id' => $this->film->id]);

    $this->deleteJson("/api/v1/users/{$this->user->id}/ratings/{$rating->id}", [], $this->headers)
        ->assertNotFound()
        ->assertExactJson(['message' => 'Rating not found']);

    expect(Rating::find($rating->id))->not->toBeNull();
});

test('удаление: неверный user-id — 404 User not found', function () {
    $this->deleteJson('/api/v1/users/9999/ratings/1', [], $this->headers)
        ->assertNotFound()
        ->assertExactJson(['message' => 'User not found']);
});

test('удаление оценки без токена — 401', function () {
    $this->deleteJson("/api/v1/users/{$this->user->id}/ratings/1")->assertUnauthorized();
});
