<?php

declare(strict_types=1);

use App\Modules\Accounting\Http\Controllers\JournalController;
use App\Modules\Accounting\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

/*
 * Finance — the kc_i_ → kc_t_ → kc_l_ flow (/api/v1/admin/*).
 * Gated to admin + superadmin via route middleware (see AccountingServiceProvider).
 */
Route::prefix('v1/admin')->group(function (): void {
    // kc_l_ ledger — general journal (manual postings + reads for reports).
    Route::get('journal', [JournalController::class, 'index']);
    Route::post('journal', [JournalController::class, 'store']);

    // kc_t_ transactions — create money events; auto-post to the ledger.
    Route::get('transactions', [TransactionController::class, 'index']);
    Route::post('transactions', [TransactionController::class, 'store']);

    // kc_l_ ledger report.
    Route::get('ledger/trial-balance', [TransactionController::class, 'trialBalance']);
});
