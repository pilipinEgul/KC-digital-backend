<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the general-journal routes behind auth + RBAC (admin or superadmin).
 */
final class AccountingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware(['api', 'auth:sanctum', 'role:admin|superadmin'])
            ->prefix('api')
            ->group(__DIR__.'/../Routes/api.php');
    }
}
