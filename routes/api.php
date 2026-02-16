<?php

use App\Http\Controllers\Api\FilmsController;
use App\Http\Controllers\Api\PeopleController;
use App\Http\Controllers\Api\v1\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toIso8601String()
    ]);
});

Route::prefix('v1')
->group(function () {
    Route::middleware('auth:api')->group(function () {});

    // Authentication routes
    Route::prefix('auth')->group(function () {
        // Public routes (no auth required)
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);

        // Protected routes (require authentication)
        Route::middleware('auth:api')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/user', [AuthController::class, 'getCurrentUser']);
        });
    });

    // SWAPI routes (Star Wars API integration) - Require authentication
    Route::middleware('auth')->prefix('swapi')->group(function () {
        // People endpoints
        // GET /api/v1/swapi/people?name=Luke&page=1&limit=10&extended=true
        Route::get('/people', [PeopleController::class, 'index']);
        // GET /api/v1/swapi/people/1?extended=true
        Route::get('/people/{id}', [PeopleController::class, 'show']);

        // Films endpoints
        // GET /api/v1/swapi/films?title=Hope&page=1&limit=10&extended=true
        Route::get('/films', [FilmsController::class, 'index']);
        // GET /api/v1/swapi/films/1?extended=true
        Route::get('/films/{id}', [FilmsController::class, 'show']);
    });
});
