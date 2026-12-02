<?php

declare(strict_types=1);

namespace App\Modules\Shared\Security;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Resolves the shared HMAC secret for a given API key.
 *
 * Secrets live in the `api_clients` table (hashed key lookup) and are cached
 * briefly to keep the hot path off the database. A config-based fallback keeps
 * local development frictionless before any clients are seeded.
 */
final class ApiClientResolver
{
    public function secretFor(string $apiKey): ?string
    {
        // Local/dev convenience: a single client defined via env.
        $devKey = (string) config('kc.signature.dev_key', '');
        if ($devKey !== '' && hash_equals($devKey, $apiKey)) {
            $devSecret = (string) config('kc.signature.dev_secret', '');

            return $devSecret !== '' ? $devSecret : null;
        }

        return Cache::remember(
            "kc:api_client:{$apiKey}",
            now()->addSeconds(60),
            function () use ($apiKey): ?string {
                $row = DB::table('api_clients')
                    ->where('key', $apiKey)
                    ->whereNull('revoked_at')
                    ->first(['secret']);

                return $row?->secret;
            },
        );
    }
}
