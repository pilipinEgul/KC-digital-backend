<?php

declare(strict_types=1);

use App\Http\Controllers\DiscoveryCallController;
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

    // Discovery-call bookings (public create; admin reads come later).
    Route::post('/discovery-calls', [DiscoveryCallController::class, 'store'])
        ->middleware('throttle:10,1');
    Route::get('/discovery-calls', [DiscoveryCallController::class, 'index']);
});
