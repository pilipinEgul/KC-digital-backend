<?php

declare(strict_types=1);

use App\Modules\Accounting\Http\Controllers\JournalController;
use Illuminate\Support\Facades\Route;

/*
 * General journal (/api/v1/admin/journal).
 * Gated to admin + superadmin via route middleware (see AccountingServiceProvider).
 */
Route::prefix('v1/admin')->group(function (): void {
    Route::get('journal', [JournalController::class, 'index']);
    Route::post('journal', [JournalController::class, 'store']);
});
