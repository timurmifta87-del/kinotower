<?php

use App\Models\Category;
use App\Models\Country;
use App\Models\Film;
use App\Models\Gender;

/**
 * GET /api/v1/categories, /api/v1/countries, /api/v1/genders
 */

test('список жанров: родительский жанр и количество фильмов', function () {
    $action = Category::factory()->create(['name' => 'Боевик']);
    $western = Category::factory()->create(['name' => 'Вестерн', 'parent_id' => $action->id]);
    $deleted = Category::factory()->create(['name' => 'Удалённый']);
    $deleted->delete();

    $country = Country::factory()->create();
    $films = Film::factory()->count(3)->create(['country_id' => $country->id]);
    $films[0]->categories()->attach([$action->id, $western->id]);
    $films[1]->categories()->attach($western->id);
    $films[2]->categories()->attach($western->id);
    $films[2]->delete(); // удалённый фильм не считается

    assertJsonResponse($this->getJson('/api/v1/categories'), 200)
        ->assertExactJson([
            'categories' => [
                ['id' => $action->id, 'name' => 'Боевик', 'parentCategory' => null, 'filmCount' => 1],
                [
                    'id' => $western->id,
                    'name' => 'Вестерн',
                    'parentCategory' => ['id' => $action->id, 'name' => 'Боевик'],
                    'filmCount' => 2,
                ],
            ],
        ]);
});

test('список стран с количеством фильмов', function () {
    $russia = Country::factory()->create(['name' => 'Россия']);
    $usa = Country::factory()->create(['name' => 'США']);
    Film::factory()->count(2)->create(['country_id' => $russia->id]);

    assertJsonResponse($this->getJson('/api/v1/countries'), 200)
        ->assertExactJson([
            'countries' => [
                ['id' => $russia->id, 'name' => 'Россия', 'filmCount' => 2],
                ['id' => $usa->id, 'name' => 'США', 'filmCount' => 0],
            ],
        ]);
});

test('список полов', function () {
    $male = Gender::factory()->create(['name' => 'Мужской']);
    $female = Gender::factory()->create(['name' => 'Женский']);

    assertJsonResponse($this->getJson('/api/v1/genders'), 200)
        ->assertExactJson([
            'genders' => [
                ['id' => $male->id, 'name' => 'Мужской'],
                ['id' => $female->id, 'name' => 'Женский'],
            ],
        ]);
});

test('открытые справочники доступны без токена', function (string $url) {
    $this->getJson($url)->assertOk();
})->with(['/api/v1/categories', '/api/v1/countries', '/api/v1/genders', '/api/v1/films']);

test('несуществующий адрес API — 404 в JSON', function () {
    assertJsonResponse($this->getJson('/api/v1/unknown'), 404);
});
