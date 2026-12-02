<?php

declare(strict_types=1);

use App\Modules\Brand\Http\Controllers\BrandController;
use Illuminate\Support\Facades\Route;

/*
 * Brand module API routes.
 * Loaded by BrandServiceProvider under the /api/v1 prefix with the
 * 'auth:sanctum' + 'signed.payload' middleware group (see bootstrap/app.php).
 */
Route::apiResource('brands', BrandController::class);
