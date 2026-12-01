<?php

use App\Models\Film;
use App\Models\Gender;
use App\Models\Rating;
use App\Models\Review;
use App\Models\User;

/**
 * GET /api/v1/users/{id}, PUT /api/v1/users, DELETE /api/v1/users
 */

// ---------- GET /users/{id} ----------

test('данные пользователя', function () {
    [$user, $headers] = userWithToken([
        'fio' => 'Ivanov Ivan',
        'email' => 'ivanov@ivan.kz',
        'birthday' => '2006-04-15',
    ]);

    $films = Film::factory()->count(3)->create();
    Review::factory()->count(2)->create(['user_id' => $user->id, 'film_id' => $films[0]->id]);
    foreach ($films as $film) {
        Rating::factory()->create(['user_id' => $user->id, 'film_id' => $film->id]);
    }

    assertJsonResponse($this->getJson('/api/v1/users/' . $user->id, $headers), 200)
        ->assertExactJson([
            'id' => $user->id,
            'fio' => 'Ivanov Ivan',
            'email' => 'ivanov@ivan.kz',
            'birthday' => '2006-04-15',
            'gender' => ['id' => $user->gender->id, 'name' => $user->gender->name],
            'reviewCount' => 2,
            'ratingCount' => 3,
        ]);
});

test('данные пользователя без токена — 401', function () {
    $user = createUser();

    assertJsonResponse($this->getJson('/api/v1/users/' . $user->id), 401);
});

test('данные несуществующего пользователя — 404 User not found', function () {
    [, $headers] = userWithToken();

    assertJsonResponse($this->getJson('/api/v1/users/9999', $headers), 404)
        ->assertExactJson(['message' => 'User not found']);
});

test('данные другого пользователя — 403', function () {
    [, $headers] = userWithToken();
    $other = createUser();

    assertJsonResponse($this->getJson('/api/v1/users/' . $other->id, $headers), 403)
        ->assertExactJson(['message' => 'Forbidden']);
});

// ---------- PUT /users ----------

test('обновление своих данных', function () {
    [$user, $headers] = userWithToken();
    $female = Gender::factory()->create(['name' => 'Женский']);

    assertJsonResponse($this->putJson('/api/v1/users', [
        'fio' => 'Petrova Anna',
        'email' => 'petrova@anna.kz',
        'birthday' => '2005-01-20',
        'gender_id' => $female->id,
    ], $headers), 200)->assertExactJson(['status' => 'success']);

    $user->refresh();
    expect($user->fio)->toBe('Petrova Anna')
        ->and($user->email)->toBe('petrova@anna.kz')
        ->and($user->birthday->format('Y-m-d'))->toBe('2005-01-20')
        ->and($user->gender_id)->toBe($female->id);
});

test('обновление: свой текущий email можно оставить', function () {
    [$user, $headers] = userWithToken(['email' => 'me@ivan.kz']);

    $this->putJson('/api/v1/users', [
        'fio' => 'New Name',
        'email' => 'me@ivan.kz',
        'birthday' => '2006-04-15',
        'gender_id' => $user->gender_id,
    ], $headers)->assertOk();
});

test('обновление: email другого пользователя — 422', function () {
    [$user, $headers] = userWithToken();
    createUser(['email' => 'taken@ivan.kz']);

    $this->putJson('/api/v1/users', [
        'fio' => 'Ivanov Ivan',
        'email' => 'taken@ivan.kz',
        'birthday' => '2006-04-15',
        'gender_id' => $user->gender_id,
    ], $headers)->assertUnprocessable()->assertJsonValidationErrors('email');
});

test('обновление: ошибки валидации — 422', function (array $body, array $fields) {
    [, $headers] = userWithToken();

    assertJsonResponse($this->putJson('/api/v1/users', $body, $headers), 422)
        ->assertJsonValidationErrors($fields);
})->with([
    'пустое тело' => [[], ['fio', 'email', 'birthday', 'gender_id']],
    'неверные значения' => [
        ['fio' => 'A', 'email' => 'bad', 'birthday' => 'xx', 'gender_id' => 999],
        ['fio', 'email', 'birthday', 'gender_id'],
    ],
]);

test('обновление без токена — 401', function () {
    $this->putJson('/api/v1/users', [])->assertUnauthorized();
});

// ---------- DELETE /users ----------

test('удаление своего аккаунта: 204, мягкое удаление, токены удалены', function () {
    [$user, $headers] = userWithToken();

    $response = $this->deleteJson('/api/v1/users', [], $headers);

    $response->assertNoContent();
    expect($response->getContent())->toBe('')
        ->and(User::find($user->id))->toBeNull()
        ->and(User::withTrashed()->find($user->id)->deleted_at)->not->toBeNull()
        ->and($user->tokens()->count())->toBe(0);

    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/users/' . $user->id, $headers)->assertUnauthorized();
});

test('удаление аккаунта без токена — 401', function () {
    $this->deleteJson('/api/v1/users')->assertUnauthorized();
});
