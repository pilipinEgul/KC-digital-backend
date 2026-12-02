<?php

declare(strict_types=1);

namespace App\Modules\Shared\Security;

use Illuminate\Support\Facades\Cache;

/**
 * Single-use nonce tracking.
 *
 * `claim()` is atomic: Cache::add() stores the key only if it does not already
 * exist and returns true only on the first attempt, so a replayed nonce within
 * the TTL window is rejected. This uses the cache abstraction (Redis in
 * production via CACHE_STORE=redis) so it also runs on the database/file/array
 * stores in local and CI environments without a Redis server.
 */
final class NonceStore
{
    private const PREFIX = 'kc:nonce:';

    public function claim(string $nonce, int $ttlSeconds): bool
    {
        return Cache::add(self::PREFIX.$nonce, true, $ttlSeconds);
    }
}
