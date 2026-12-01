<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CategoryFilmController;
use App\Http\Controllers\Admin\CountryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FilmController;
use App\Http\Controllers\Admin\RatingFilmController;
use App\Http\Controllers\Admin\ReviewFilmController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Все маршруты подключаются RouteServiceProvider'ом
// с префиксом /admin и группой посредников 'admin'.

Route::middleware('guest:admin')->group(function () {
    Route::get('/login', [AuthController::class, 'index'])->name('admin.login');
    Route::post('/login', [AuthController::class, 'login'])->name('admin.login.submit');
});

Route::middleware('auth:admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('home');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // CRUD стран и жанров (экшен show не используется)
    Route::resource('countries', CountryController::class)->except(['show']);
    Route::resource('categories', CategoryController::class)->except(['show']);

    // CRUD фильмов (страница фильма — это список его жанров, поэтому show не нужен)
    Route::resource('films', FilmController::class)->except(['show']);

    // Жанры фильма: /admin/films/{film}/categories
    Route::resource('films.categories', CategoryFilmController::class)
        ->only(['index', 'create', 'store', 'destroy']);

    // Пользователи: список, удаление, восстановление удалённых
    Route::resource('users', UserController::class)->only(['index', 'destroy']);
    Route::patch('users/{user}/restore', [UserController::class, 'restore'])
        ->name('users.restore')
        ->withTrashed(); // разрешает найти мягко удалённого пользователя

    // Отзывы: список (все или выбранного фильма), одобрение, удаление
    Route::resource('reviews', ReviewFilmController::class)->only(['index', 'destroy']);
    Route::patch('reviews/{review}/approved', [ReviewFilmController::class, 'approved'])
        ->name('reviews.approved');

    // Оценки: список (все или выбранного фильма), удаление
    Route::resource('ratings', RatingFilmController::class)->only(['index', 'destroy']);
});
