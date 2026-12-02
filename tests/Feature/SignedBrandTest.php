<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * End-to-end tests for the signed-request layer against POST /api/v1/brands.
 * Exercises the full stack: auth:sanctum → VerifySignature → controller →
 * service → repository → database.
 */
final class SignedBrandTest extends TestCase
{
    use RefreshDatabase;

    private string $key = 'kc_local_public_key';

    private string $secret = 'local-dev-secret-change-me';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('kc.signature.dev_key', $this->key);
        config()->set('kc.signature.dev_secret', $this->secret);

        Role::findOrCreate('brand', 'web');
    }

    private function actingAsBrand(): User
    {
        $user = User::factory()->create();
        $user->assignRole('brand');
        Sanctum::actingAs($user);

        return $user;
    }

    /**
     * @param  array<string, string>  $override
     * @return array<string, string>
     */
    private function signedServer(string $method, string $path, string $body, array $override = []): array
    {
        $timestamp = (string) time();
        $nonce = '11111111-2222-4333-8444-555555555555';
        $canonical = implode("\n", [strtoupper($method), $path, $timestamp, $nonce, $body]);
        $signature = hash_hmac('sha256', $canonical, $this->secret);

        return array_merge([
            'HTTP_X_API_KEY' => $this->key,
            'HTTP_X_TIMESTAMP' => $timestamp,
            'HTTP_X_NONCE' => $nonce,
            'HTTP_X_SIGNATURE' => $signature,
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
        ], $override);
    }

    public function test_valid_signed_request_creates_a_brand(): void
    {
        $user = $this->actingAsBrand();
        $body = '{"industry":"Retail","name":"Acme Co","website":"https://acme.example"}';
        $server = $this->signedServer('POST', '/api/v1/brands', $body);

        $response = $this->call('POST', '/api/v1/brands', [], [], [], $server, $body);

        $response->assertStatus(201);
        $response->assertJsonPath('data.name', 'Acme Co');
        $this->assertDatabaseHas('brands', ['name' => 'Acme Co', 'owner_id' => $user->id]);
    }

    public function test_replayed_nonce_is_rejected(): void
    {
        $this->actingAsBrand();
        $body = '{"name":"Replay Co"}';
        $server = $this->signedServer('POST', '/api/v1/brands', $body);

        $this->call('POST', '/api/v1/brands', [], [], [], $server, $body)->assertStatus(201);

        // Identical request (same nonce) must be rejected as a replay.
        $this->call('POST', '/api/v1/brands', [], [], [], $server, $body)->assertStatus(409);
    }

    public function test_tampered_body_is_rejected(): void
    {
        $this->actingAsBrand();
        $signedBody = '{"name":"Original Co"}';
        $server = $this->signedServer('POST', '/api/v1/brands', $signedBody);

        // Send a different body than the one the signature was computed over.
        $tampered = '{"name":"Tampered Co"}';
        $this->call('POST', '/api/v1/brands', [], [], [], $server, $tampered)->assertStatus(401);
    }

    public function test_expired_timestamp_is_rejected(): void
    {
        $this->actingAsBrand();
        $body = '{"name":"Stale Co"}';
        $old = (string) (time() - 1000);
        $nonce = '99999999-2222-4333-8444-555555555555';
        $canonical = implode("\n", ['POST', '/api/v1/brands', $old, $nonce, $body]);
        $signature = hash_hmac('sha256', $canonical, $this->secret);

        $server = [
            'HTTP_X_API_KEY' => $this->key,
            'HTTP_X_TIMESTAMP' => $old,
            'HTTP_X_NONCE' => $nonce,
            'HTTP_X_SIGNATURE' => $signature,
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
        ];

        $this->call('POST', '/api/v1/brands', [], [], [], $server, $body)->assertStatus(401);
    }

    public function test_missing_signature_headers_are_rejected(): void
    {
        $this->actingAsBrand();

        $this->postJson('/api/v1/brands', ['name' => 'No Headers Co'])->assertStatus(401);
    }
}
