<?php

namespace Tests\Feature\Worker;

use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

trait SignedRequests
{
    protected string $secret = 'test-worker-secret-0123456789abcdef-xyz';

    protected function setUpSecret(): void
    {
        config(['worker.secret' => $this->secret]);
    }

    /** Sends a signed POST like the worker does; overrides let a test break one part. */
    protected function signedPost(string $path, ?array $payload = null, array $override = []): TestResponse
    {
        $body = $payload === null ? '' : json_encode($payload, JSON_UNESCAPED_UNICODE);
        $timestamp = (string) ($override['timestamp'] ?? time());
        $nonce = $override['nonce'] ?? (string) Str::uuid();
        $canonical = implode("\n", [$timestamp, $nonce, 'POST', $path, hash('sha256', $override['signed_body'] ?? $body)]);
        $signature = $override['signature'] ?? hash_hmac('sha256', $canonical, $override['secret'] ?? $this->secret);

        return $this->call('POST', $path, [], [], [], [
            'HTTP_X_WORKER_TIMESTAMP' => $timestamp,
            'HTTP_X_WORKER_NONCE' => $nonce,
            'HTTP_X_WORKER_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], $body);
    }
}
