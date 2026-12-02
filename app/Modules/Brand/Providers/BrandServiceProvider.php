<?php

declare(strict_types=1);

namespace App\Modules\Brand\Providers;

use App\Modules\Brand\Models\Brand;
use App\Modules\Brand\Policies\BrandPolicy;
use App\Modules\Brand\Repositories\BrandRepositoryInterface;
use App\Modules\Brand\Repositories\EloquentBrandRepository;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the Brand module: repository binding, policy, and versioned routes.
 * Registered in bootstrap/providers.php alongside the other module providers.
 */
final class BrandServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BrandRepositoryInterface::class, EloquentBrandRepository::class);
    }

    public function boot(): void
    {
        Gate::policy(Brand::class, BrandPolicy::class);

        Route::middleware(['api', 'auth:sanctum', 'signed.payload'])
            ->prefix('api/v1')
            ->group(__DIR__.'/../Routes/api.php');
    }
}
