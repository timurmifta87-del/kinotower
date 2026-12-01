<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CountryController;
use App\Http\Controllers\Api\FilmController;
use App\Http\Controllers\Api\FilmReviewController;
use App\Http\Controllers\Api\GenderController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserRatingController;
use App\Http\Controllers\Api\UserReviewController;
use Illuminate\Support\Facades\Route;

// Базовый адрес: /api/v1 (префикс /api добавляет Laravel)
Route::prefix('v1')->group(function () {

    // ---------- Открытые эндпоинты ----------
    Route::get('/films', [FilmController::class, 'index']);
    Route::get('/films/{id}', [FilmController::class, 'show']);
    Route::get('/films/{id}/reviews', [FilmReviewController::class, 'index']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/countries', [CountryController::class, 'index']);
    Route::get('/genders', [GenderController::class, 'index']);

    Route::post('/auth/signup', [AuthController::class, 'signup']);
    Route::post('/auth/signin', [AuthController::class, 'signin']);

    // ---------- Закрытые эндпоинты (Authorization: Bearer <token>) ----------
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/signout', [AuthController::class, 'signout']);

        Route::get('/users/{id}', [UserController::class, 'show']);
        Route::put('/users', [UserController::class, 'update']);
        Route::delete('/users', [UserController::class, 'destroy']);

        Route::get('/users/{userId}/reviews', [UserReviewController::class, 'index']);
        Route::post('/users/{userId}/reviews', [UserReviewController::class, 'store']);
        Route::delete('/users/{userId}/reviews/{id}', [UserReviewController::class, 'destroy']);

        Route::get('/users/{userId}/ratings', [UserRatingController::class, 'index']);
        Route::post('/users/{userId}/ratings', [UserRatingController::class, 'store']);
        Route::delete('/users/{userId}/ratings/{id}', [UserRatingController::class, 'destroy']);
    });
});
