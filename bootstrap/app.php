<?php

declare(strict_types=1);

use App\Modules\Shared\Http\Middleware\VerifySignature;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        // Alias for the HMAC payload-signature layer + spatie RBAC middleware.
        $middleware->alias([
            'admin.token' => \App\Http\Middleware\VerifyAdminToken::class,
            'signed.payload' => VerifySignature::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        // API rate limiting is defined in a RateLimiter (see AppServiceProvider).
        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, $request) {
            // JSON-only error envelope for API routes.
            if ($request->is('api/*') && $request->expectsJson()) {
                // Let framework HTTP exceptions keep their status codes.
            }
        });
    })
    ->create();
