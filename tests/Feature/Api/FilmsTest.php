<?php

use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use App\Models\Rating;
use App\Models\Review;

/**
 * GET /api/v1/films и GET /api/v1/films/{id}
 */
beforeEach(function () {
    $this->russia = Country::factory()->create(['name' => 'Россия']);
    $this->usa = Country::factory()->create(['name' => 'США']);
    $this->drama = Category::factory()->create(['name' => 'Драма']);
    $this->comedy = Category::factory()->create(['name' => 'Комедия']);

    // В — Россия, драма, 2000;  Б — США, комедия, 2010;  А — США, драма+комедия, 1990
    $this->filmV = Film::factory()->create(['name' => 'Вечер', 'country_id' => $this->russia->id, 'year_of_issue' => 2000]);
    $this->filmB = Film::factory()->create(['name' => 'Буря', 'country_id' => $this->usa->id, 'year_of_issue' => 2010]);
    $this->filmA = Film::factory()->create(['name' => 'Аврора', 'country_id' => $this->usa->id, 'year_of_issue' => 1990]);

    $this->filmV->categories()->attach($this->drama->id);
    $this->filmB->categories()->attach($this->comedy->id);
    $this->filmA->categories()->attach([$this->drama->id, $this->comedy->id]);

    // Рейтинги: Вечер 5 и 4 (4.5), Буря 5, Аврора — нет оценок
    // (порядок по рейтингу специально не совпадает с порядком по названию)
    $user1 = createUser();
    $user2 = createUser();
    Rating::factory()->create(['film_id' => $this->filmV->id, 'user_id' => $user1->id, 'ball' => 5]);
    Rating::factory()->create(['film_id' => $this->filmV->id, 'user_id' => $user2->id, 'ball' => 4]);
    Rating::factory()->create(['film_id' => $this->filmB->id, 'user_id' => $user1->id, 'ball' => 5]);

    // Отзывы у «Вечера»: 2 одобренных и 1 на модерации
    Review::factory()->count(2)->create(['film_id' => $this->filmV->id, 'user_id' => $user1->id, 'is_approved' => 1]);
    Review::factory()->create(['film_id' => $this->filmV->id, 'user_id' => $user2->id, 'is_approved' => 0]);
});

function filmNames($response): array
{
    return collect($response->json('films'))->pluck('name')->all();
}

test('список фильмов: структура ответа и значения по умолчанию', function () {
    $response = assertJsonResponse($this->getJson('/api/v1/films'), 200);

    $response->assertJsonStructure([
        'page', 'size', 'total',
        'films' => [[
            'id', 'name', 'duration', 'year_of_issue', 'age', 'link_img', 'link_kinopoisk',
            'link_video', 'created_at', 'country' => ['id', 'name'],
            'categories', 'ratingAvg', 'reviewCount',
        ]],
    ]);

    expect($response->json('page'))->toBe(1)
        ->and($response->json('size'))->toBe(3)
        ->and($response->json('total'))->toBe(3)
        // по умолчанию сортировка по названию по возрастанию
        ->and(filmNames($response))->toBe(['Аврора', 'Буря', 'Вечер'])
        ->and($response->json('films.0.created_at'))->toMatch(ISO_DATE_REGEX);
});

test('список фильмов: страна, жанры, средний рейтинг и число одобренных отзывов', function () {
    $film = collect($this->getJson('/api/v1/films')->json('films'))->firstWhere('name', 'Вечер');

    expect($film['country'])->toBe(['id' => $this->russia->id, 'name' => 'Россия'])
        ->and($film['categories'])->toBe([['id' => $this->drama->id, 'name' => 'Драма']])
        ->and($film['ratingAvg'])->toEqual(4.5)
        ->and($film['reviewCount'])->toBe(2); // отзыв на модерации не считается
});

test('список фильмов: пагинация page и size', function () {
    $response = $this->getJson('/api/v1/films?page=2&size=2');

    $response->assertOk()->assertJson(['page' => 2, 'size' => 1, 'total' => 3]);
    expect(filmNames($response))->toBe(['Вечер']);

    $response = $this->getJson('/api/v1/films?page=1&size=2');
    expect($response->json('size'))->toBe(2)->and(filmNames($response))->toBe(['Аврора', 'Буря']);
});

test('список фильмов: страница за пределами — пустой массив', function () {
    $this->getJson('/api/v1/films?page=5&size=2')
        ->assertOk()
        ->assertJson(['page' => 5, 'size' => 0, 'total' => 3, 'films' => []]);
});

test('список фильмов: сортировка по названию по убыванию', function () {
    expect(filmNames($this->getJson('/api/v1/films?sortBy=name&sortDir=desc')))
        ->toBe(['Вечер', 'Буря', 'Аврора']);
});

test('список фильмов: сортировка по году', function () {
    expect(filmNames($this->getJson('/api/v1/films?sortBy=year')))
        ->toBe(['Аврора', 'Вечер', 'Буря'])
        ->and(filmNames($this->getJson('/api/v1/films?sortBy=year&sortDir=desc')))
        ->toBe(['Буря', 'Вечер', 'Аврора']);
});

test('список фильмов: сортировка по среднему рейтингу', function () {
    expect(filmNames($this->getJson('/api/v1/films?sortBy=rating&sortDir=desc')))
        ->toBe(['Буря', 'Вечер', 'Аврора'])
        ->and(filmNames($this->getJson('/api/v1/films?sortBy=rating&sortDir=asc')))
        ->toBe(['Аврора', 'Вечер', 'Буря']);
});

test('список фильмов: фильтр по жанру', function () {
    $response = $this->getJson('/api/v1/films?category=' . $this->drama->id);

    expect($response->json('total'))->toBe(2)
        ->and(filmNames($response))->toBe(['Аврора', 'Вечер']);
});

test('список фильмов: фильтр по стране', function () {
    $response = $this->getJson('/api/v1/films?country=' . $this->usa->id);

    expect($response->json('total'))->toBe(2)
        ->and(filmNames($response))->toBe(['Аврора', 'Буря']);
});

test('список фильмов: фильтры со значением 0 не применяются', function () {
    expect($this->getJson('/api/v1/films?category=0&country=0')->json('total'))->toBe(3);
});

test('список фильмов: фильтр по жанру и стране вместе', function () {
    $response = $this->getJson("/api/v1/films?category={$this->comedy->id}&country={$this->usa->id}&sortDir=desc");

    expect(filmNames($response))->toBe(['Буря', 'Аврора']);
});

test('список фильмов: поиск по названию', function () {
    $response = $this->getJson('/api/v1/films?search=' . urlencode('Бур'));

    expect($response->json('total'))->toBe(1)->and(filmNames($response))->toBe(['Буря']);
});

test('список фильмов: удалённые фильмы не выводятся', function () {
    $this->filmB->delete();

    expect(filmNames($this->getJson('/api/v1/films')))->toBe(['Аврора', 'Вечер']);
});

test('список фильмов: некорректные параметры — ошибка 422', function (string $query) {
    assertJsonResponse($this->getJson('/api/v1/films?' . $query), 422);
})->with([
    'size меньше 1' => 'size=0',
    'page меньше 1' => 'page=0',
    'неизвестное поле сортировки' => 'sortBy=duration',
    'неизвестное направление' => 'sortDir=up',
]);

test('фильм по id', function () {
    $response = assertJsonResponse($this->getJson('/api/v1/films/' . $this->filmV->id), 200);

    $response->assertJson([
        'id' => $this->filmV->id,
        'name' => 'Вечер',
        'year_of_issue' => 2000,
        'country' => ['id' => $this->russia->id, 'name' => 'Россия'],
        'categories' => [['id' => $this->drama->id, 'name' => 'Драма']],
        'ratingAvg' => 4.5,
        'reviewCount' => 2,
    ]);
    expect($response->json('created_at'))->toMatch(ISO_DATE_REGEX);
});

test('фильм без оценок: ratingAvg = 0, пустые ссылки = null', function () {
    $this->getJson('/api/v1/films/' . $this->filmA->id)
        ->assertOk()
        ->assertJson(['ratingAvg' => 0, 'reviewCount' => 0, 'link_img' => null, 'link_kinopoisk' => null]);
});

test('фильм по неверному id — 404 Film not found', function (string $id) {
    assertJsonResponse($this->getJson('/api/v1/films/' . $id), 404)
        ->assertExactJson(['message' => 'Film not found']);
})->with(['несуществующий' => '9999', 'не число' => 'abc']);

test('удалённый фильм по id — 404', function () {
    $this->filmV->delete();

    $this->getJson('/api/v1/films/' . $this->filmV->id)
        ->assertNotFound()
        ->assertExactJson(['message' => 'Film not found']);
});
