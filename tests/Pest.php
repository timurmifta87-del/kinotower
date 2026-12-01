<?php

use App\Models\Gender;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
| Feature-тесты работают на отдельной БД SQLite в памяти (см. phpunit.xml),
| RefreshDatabase пересоздаёт её перед каждым тестом — рабочая MySQL не затрагивается.
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Помощники для тестов API
|--------------------------------------------------------------------------
*/

/** Формат даты из спецификации: 2032-01-31T21:59:35.000Z */
const ISO_DATE_REGEX = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z$/';

/** Создаёт пользователя с известным паролем asdf1234. */
function createUser(array $attributes = []): User
{
    $gender = Gender::first() ?? Gender::factory()->create(['name' => 'Мужской']);

    return User::factory()->create(array_merge([
        'gender_id' => $gender->id,
        'password' => 'asdf1234',
    ], $attributes));
}

/** Создаёт пользователя и возвращает [пользователь, заголовки с Bearer-токеном]. */
function userWithToken(array $attributes = []): array
{
    $user = createUser($attributes);
    $token = $user->createToken('test')->plainTextToken;

    return [$user, ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json']];
}

/** Проверка, что ответ — JSON с нужным кодом. */
function assertJsonResponse(TestResponse $response, int $status): TestResponse
{
    $response->assertStatus($status);
    expect($response->headers->get('Content-Type'))->toContain('application/json');

    return $response;
}
