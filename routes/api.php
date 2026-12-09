<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DiscoveryCallController;
use App\Http\Controllers\VacancyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API — versioned root
|--------------------------------------------------------------------------
| Module-specific resources (brands, creators, …) are registered by each
| module's service provider under /api/v1. This file holds cross-cutting,
| unauthenticated endpoints.
*/

Route::prefix('v1')->group(function (): void {
    Route::get('/status', fn () => response()->json([
        'service' => 'kc-api',
        'version' => 'v1',
        'status' => 'ok',
    ]));

    // Authenticated identity check.
    Route::middleware('auth:sanctum')->get('/me', fn (Request $request) => $request->user());

    // Session auth for the Next.js BFF (Sanctum personal access tokens).
    Route::prefix('auth')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // Discovery-call bookings — public create only.
    Route::post('/discovery-calls', [DiscoveryCallController::class, 'store'])
        ->middleware('throttle:10,1');

    // Hiring — public careers surface.
    Route::get('/vacancies', [VacancyController::class, 'index']);
    Route::get('/vacancies/{vacancy}', [VacancyController::class, 'show']);
    Route::post('/vacancies/{vacancy}/applications', [VacancyController::class, 'apply'])
        ->middleware('throttle:10,1');

    // Hiring — admin management (interim token guard).
    Route::middleware('admin.token')->prefix('admin')->group(function (): void {
        Route::get('/vacancies', [VacancyController::class, 'adminIndex']);
        Route::post('/vacancies', [VacancyController::class, 'store']);
        Route::patch('/vacancies/{vacancy}', [VacancyController::class, 'update']);
        Route::get('/vacancies/{vacancy}/applications', [VacancyController::class, 'applications']);
        Route::patch('/vacancies/{vacancy}/applications/{application}', [VacancyController::class, 'updateApplication']);

        // Discovery-call bookings management.
        Route::get('/discovery-calls', [DiscoveryCallController::class, 'index']);
        Route::patch('/discovery-calls/{discoveryCall}', [DiscoveryCallController::class, 'update']);
    });
});
