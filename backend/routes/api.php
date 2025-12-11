<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\YandexReviewsController;
use App\Http\Controllers\YandexSettingsController;
use App\Http\Controllers\YandexSummaryController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [UserController::class, 'current']);

    Route::get('/settings', [YandexSettingsController::class, 'show']);
    Route::post('/settings', [YandexSettingsController::class, 'update']);

    Route::get('/summary', YandexSummaryController::class);
    Route::get('/reviews', YandexReviewsController::class);

    Route::apiResource('tasks', TaskController::class);
});
