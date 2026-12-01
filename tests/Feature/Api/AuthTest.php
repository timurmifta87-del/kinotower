<?php

use App\Models\Gender;
use App\Models\User;

/**
 * POST /api/v1/auth/signup, /auth/signin, /auth/signout
 */
beforeEach(function () {
    $this->gender = Gender::factory()->create(['name' => 'Мужской']);

    $this->signupData = [
        'fio' => 'Ivanov Ivan',
        'email' => 'ivanov@ivan.kz',
        'password' => 'asdf1234',
        'birthday' => '2006-04-15',
        'gender_id' => $this->gender->id,
    ];
});

// ---------- signup ----------

test('регистрация: 201, токен и данные пользователя', function () {
    $response = assertJsonResponse($this->postJson('/api/v1/auth/signup', $this->signupData), 201);

    $user = User::where('email', 'ivanov@ivan.kz')->firstOrFail();

    $response->assertJson(['status' => 'success', 'id' => $user->id, 'fio' => 'Ivanov Ivan']);
    expect($response->json('token'))->toBeString()->not->toBeEmpty()
        ->and($user->password)->not->toBe('asdf1234') // пароль захеширован
        ->and($user->birthday->format('Y-m-d'))->toBe('2006-04-15');

    // выданный токен работает на закрытых эндпоинтах
    $this->withToken($response->json('token'))
        ->getJson('/api/v1/users/' . $user->id)
        ->assertOk();
});

test('регистрация: ошибки валидации — 422', function (array $override, string $field) {
    assertJsonResponse($this->postJson('/api/v1/auth/signup', array_merge($this->signupData, $override)), 422)
        ->assertJsonValidationErrors($field);
})->with([
    'нет fio' => [['fio' => ''], 'fio'],
    'fio короче 2' => [['fio' => 'A'], 'fio'],
    'fio длиннее 150' => [['fio' => str_repeat('a', 151)], 'fio'],
    'нет email' => [['email' => ''], 'email'],
    'email неверный' => [['email' => 'not-email'], 'email'],
    'email длиннее 50' => [['email' => str_repeat('a', 45) . '@ya.ru'], 'email'],
    'пароль короче 6' => [['password' => '12345'], 'password'],
    'нет даты рождения' => [['birthday' => ''], 'birthday'],
    'дата рождения неверная' => [['birthday' => 'вчера'], 'birthday'],
    'нет пола' => [['gender_id' => ''], 'gender_id'],
    'несуществующий пол' => [['gender_id' => 999], 'gender_id'],
]);

test('регистрация: email уже занят — 422', function () {
    createUser(['email' => 'ivanov@ivan.kz']);

    $this->postJson('/api/v1/auth/signup', $this->signupData)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

// ---------- signin ----------

test('вход: 200, токен и данные пользователя', function () {
    $user = createUser(['email' => 'ivanov@ivan.kz', 'fio' => 'Ivanov Ivan']);

    $response = assertJsonResponse($this->postJson('/api/v1/auth/signin', [
        'email' => 'ivanov@ivan.kz',
        'password' => 'asdf1234',
    ]), 200);

    $response->assertJson(['status' => 'success', 'id' => $user->id, 'fio' => 'Ivanov Ivan']);
    expect($response->json('token'))->toBeString()->not->toBeEmpty();
});

test('вход: неверный пароль или email — 401', function (string $email, string $password) {
    createUser(['email' => 'ivanov@ivan.kz']);

    assertJsonResponse($this->postJson('/api/v1/auth/signin', compact('email', 'password')), 401)
        ->assertExactJson(['status' => 'invalid', 'message' => 'Wrong email or password']);
})->with([
    'неверный пароль' => ['ivanov@ivan.kz', 'wrong-password'],
    'неизвестный email' => ['nobody@ivan.kz', 'asdf1234'],
]);

test('вход: удалённый пользователь не может войти — 401', function () {
    createUser(['email' => 'ivanov@ivan.kz'])->delete();

    $this->postJson('/api/v1/auth/signin', ['email' => 'ivanov@ivan.kz', 'password' => 'asdf1234'])
        ->assertUnauthorized()
        ->assertJson(['status' => 'invalid']);
});

test('вход: ошибки валидации — 422', function (array $body, string $field) {
    $this->postJson('/api/v1/auth/signin', $body)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'нет email' => [['password' => 'asdf1234'], 'email'],
    'email неверный' => [['email' => 'abc', 'password' => 'asdf1234'], 'email'],
    'нет пароля' => [['email' => 'ivanov@ivan.kz'], 'password'],
    'пароль короче 6' => [['email' => 'ivanov@ivan.kz', 'password' => '123'], 'password'],
]);

// ---------- signout ----------

test('выход: 200 и токен перестаёт работать', function () {
    [$user, $headers] = userWithToken();

    assertJsonResponse($this->postJson('/api/v1/auth/signout', [], $headers), 200)
        ->assertExactJson(['status' => 'success']);

    expect($user->tokens()->count())->toBe(0);

    $this->app['auth']->forgetGuards(); // сбрасываем кеш авторизации между запросами в тесте
    $this->getJson('/api/v1/users/' . $user->id, $headers)->assertUnauthorized();
});

test('выход удаляет только текущий токен', function () {
    [$user, $headers] = userWithToken();
    $user->createToken('другое устройство');

    $this->postJson('/api/v1/auth/signout', [], $headers)->assertOk();

    expect($user->tokens()->count())->toBe(1);
});

test('выход без токена — 401', function () {
    assertJsonResponse($this->postJson('/api/v1/auth/signout'), 401);
});

test('выход с неверным токеном — 401', function () {
    $this->postJson('/api/v1/auth/signout', [], ['Authorization' => 'Bearer wrong-token'])
        ->assertUnauthorized();
});
