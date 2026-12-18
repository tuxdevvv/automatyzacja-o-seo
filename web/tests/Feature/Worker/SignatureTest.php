<?php

namespace Tests\Feature\Worker;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SignatureTest extends TestCase
{
    use RefreshDatabase, SignedRequests;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSecret();
    }

    public function test_correctly_signed_request_is_accepted(): void
    {
        $this->signedPost('/api/worker/lease')->assertNoContent();
    }

    public function test_unsigned_request_is_rejected(): void
    {
        $this->postJson('/api/worker/lease')->assertUnauthorized();
    }

    public function test_wrong_signature_is_rejected(): void
    {
        $this->signedPost('/api/worker/lease', null, ['signature' => str_repeat('0', 64)])->assertUnauthorized();
    }

    public function test_signature_made_with_another_secret_is_rejected(): void
    {
        $this->signedPost('/api/worker/lease', null, ['secret' => 'someone-elses-secret-0123456789abcdef'])->assertUnauthorized();
    }

    public function test_old_timestamp_is_rejected(): void
    {
        $this->signedPost('/api/worker/lease', null, ['timestamp' => time() - 301])->assertUnauthorized();
    }

    public function test_future_timestamp_is_rejected(): void
    {
        $this->signedPost('/api/worker/lease', null, ['timestamp' => time() + 301])->assertUnauthorized();
    }

    public function test_replayed_nonce_is_rejected(): void
    {
        $nonce = (string) Str::uuid();
        $this->signedPost('/api/worker/lease', null, ['nonce' => $nonce])->assertNoContent();
        $this->signedPost('/api/worker/lease', null, ['nonce' => $nonce])->assertUnauthorized();
    }

    public function test_tampered_body_is_rejected(): void
    {
        $this->signedPost('/api/worker/heartbeat', ['version' => '6.6.6'], ['signed_body' => '{"version":"0.1.0"}'])
            ->assertUnauthorized();
        $this->assertDatabaseCount('worker_heartbeats', 0);
    }

    public function test_missing_or_short_secret_refuses_everything(): void
    {
        foreach (['', 'too-short'] as $secret) {
            config(['worker.secret' => $secret]);
            $this->signedPost('/api/worker/lease', null, ['secret' => $secret])->assertUnauthorized();
        }
    }

    public function test_rejected_requests_do_not_store_nonces(): void
    {
        $this->signedPost('/api/worker/lease', null, ['signature' => str_repeat('0', 64)]);
        $this->assertDatabaseCount('worker_nonces', 0);
    }

    public function test_shared_signing_vectors_match(): void
    {
        $vectors = json_decode(file_get_contents(base_path('../contracts/signing-vectors.json')), true)['vectors'];
        $this->assertNotEmpty($vectors);
        foreach ($vectors as $v) {
            $canonical = implode("\n", [$v['timestamp'], $v['nonce'], $v['method'], $v['path'], hash('sha256', $v['body'])]);
            $this->assertSame($v['signature'], hash_hmac('sha256', $canonical, $v['secret']), $v['name']);
        }
    }

    public function test_every_worker_route_requires_a_signature(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/worker'));
        $this->assertCount(3, $routes);
        foreach ($routes as $route) {
            $this->assertContains(\App\Http\Middleware\VerifyWorkerSignature::class, $route->gatherMiddleware(), $route->uri());
        }
    }
}
