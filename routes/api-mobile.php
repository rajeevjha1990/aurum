<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\DashboardController;

Route::prefix('api/mobile')->group(function () {

    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);

    Route::middleware('auth:sanctum')->group(function () {

        Route::post('/dashboard', [DashboardController::class, 'index']);
        Route::post('/profile', [ProfileController::class, 'profile']);
        Route::post('/logout', [AuthController::class, 'logout']);

    });
});