<?php

declare(strict_types=1);

use App\Modules\User\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
 * Admin user management (/api/v1/admin/users).
 * Gated to admin + superadmin via route middleware (see UserServiceProvider).
 */
Route::prefix('v1/admin')->group(function (): void {
    Route::get('users', [UserController::class, 'index']);
    Route::post('users', [UserController::class, 'store']);
    Route::match(['put', 'patch'], 'users/{user}', [UserController::class, 'update']);
    Route::delete('users/{user}', [UserController::class, 'destroy']);
});
