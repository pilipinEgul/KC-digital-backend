<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Interim guard for admin endpoints until Sanctum role auth is wired:
 * requests must carry X-Admin-Token matching ADMIN_API_TOKEN. The frontend
 * attaches it server-side only, so the token never reaches the browser.
 */
class VerifyAdminToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('app.admin_api_token');

        if ($expected === '' || ! hash_equals($expected, (string) $request->header('X-Admin-Token'))) {
            abort(401, 'Invalid admin token.');
        }

        return $next($request);
    }
}
