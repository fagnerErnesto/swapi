<?php

use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\FilmsController;
use App\Http\Controllers\Api\v1\PeopleController;
use App\Http\Controllers\Api\v1\SearchLogController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toIso8601String()
    ]);
});

Route::prefix('v1')
->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        // T060-T062: Search logs API endpoints
        Route::prefix('search-logs')->group(function () {
            // IMPORTANT: Specific routes must come BEFORE parameterized routes
            Route::get('/metrics', [SearchLogController::class, 'metrics']);
            Route::get('/popular-queries', [SearchLogController::class, 'popularQueries']);
            Route::get('/{id}', [SearchLogController::class, 'show']);
            Route::get('/', [SearchLogController::class, 'index']);
        });
    });

    // Authentication routes
    Route::prefix('auth')->group(function () {
        // Public routes (no auth required)
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);

        // Protected routes (require authentication)
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/user', [AuthController::class, 'getCurrentUser']);
        });
    });

    // SWAPI routes (Star Wars API integration) - Require authentication
    // Using auth:sanctum to support both session-based (SPA) and token-based authentication
    Route::middleware('auth:sanctum')->prefix('swapi')->group(function () {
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
