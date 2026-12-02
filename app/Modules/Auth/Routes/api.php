<?php

declare(strict_types=1);

use App\Modules\Auth\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
 * Auth module routes (/api/v1/auth). Login is public; me/logout require a token.
 * These intentionally do NOT require the HMAC payload signature so the SPA/BFF
 * can authenticate before it holds any session.
 */
Route::prefix('v1/auth')->group(function (): void {
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});
