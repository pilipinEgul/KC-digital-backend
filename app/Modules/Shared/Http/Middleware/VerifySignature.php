<?php

declare(strict_types=1);

namespace App\Modules\Shared\Http\Middleware;

use App\Modules\Shared\Security\ApiClientResolver;
use App\Modules\Shared\Security\NonceStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enterprise payload-integrity verification.
 *
 * Every sensitive request must carry:
 *   X-API-Key    — identifies the calling client
 *   X-Timestamp  — unix seconds; rejected outside the tolerance window
 *   X-Nonce      — UUID; single-use, stored in Redis for the tolerance TTL
 *   X-Signature  — hex HMAC-SHA256 over the canonical request string
 *
 * Canonical string (newline-joined, order-sensitive):
 *   METHOD \n PATH \n TIMESTAMP \n NONCE \n RAW_BODY
 *
 * The client MUST send a canonical (sorted-key, whitespace-free) JSON body so
 * the bytes we hash here match the bytes it signed. We deliberately hash the
 * raw body — never a re-encoded version — to avoid serialization drift.
 *
 * Rejects: expired timestamp, replayed nonce, invalid signature, tampered body.
 */
final class VerifySignature
{
    public function __construct(
        private readonly ApiClientResolver $clients,
        private readonly NonceStore $nonces,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = (string) $request->header('X-API-Key', '');
        $timestamp = (string) $request->header('X-Timestamp', '');
        $nonce = (string) $request->header('X-Nonce', '');
        $signature = (string) $request->header('X-Signature', '');

        if ($apiKey === '' || $timestamp === '' || $nonce === '' || $signature === '') {
            return $this->reject('Missing required signature headers.', 401);
        }

        $secret = $this->clients->secretFor($apiKey);
        if ($secret === null) {
            return $this->reject('Unknown API key.', 401);
        }

        // 1) Timestamp freshness — guards against delayed replays.
        $tolerance = (int) config('kc.signature.tolerance_seconds', 300);
        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > $tolerance) {
            return $this->reject('Request timestamp expired or invalid.', 401);
        }

        // 2) Nonce single-use — atomically claim it in Redis (SETNX + TTL).
        if (! $this->nonces->claim($nonce, $tolerance)) {
            return $this->reject('Nonce already used (possible replay).', 409);
        }

        // 3) Signature — recompute over the canonical string and compare.
        $canonical = implode("\n", [
            strtoupper($request->getMethod()),
            $request->getPathInfo(),
            $timestamp,
            $nonce,
            $request->getContent(),
        ]);
        $expected = hash_hmac('sha256', $canonical, $secret);

        if (! hash_equals($expected, $signature)) {
            return $this->reject('Invalid signature (body may have been modified).', 401);
        }

        $request->attributes->set('api_client_key', $apiKey);

        return $next($request);
    }

    private function reject(string $message, int $status): Response
    {
        return response()->json([
            'message' => $message,
            'error' => 'signature_verification_failed',
        ], $status);
    }
}
