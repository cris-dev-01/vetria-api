<?php

use App\Http\Controllers\Auth\CurrentUserController;
use App\Http\Controllers\Auth\LinkController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use Illuminate\Support\Facades\Route;

Route::post('/login', LoginController::class)->middleware('throttle:login');

Route::prefix('auth/link')->group(function () {
    Route::post('/', [LinkController::class, 'request'])->middleware('throttle:auth-link');
    Route::post('/verify', [LinkController::class, 'verify'])->middleware('throttle:auth-link-verify');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', CurrentUserController::class);
    Route::post('/logout', LogoutController::class);
});
