<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CsrfAndHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_form_post_without_csrf_token_is_rejected(): void
    {
        // Laravel skips CSRF checks in the testing environment; pretend to be production.
        $this->app['env'] = 'production';
        User::factory()->create(['email' => 'anna@example.com']);

        $this->post('/login', ['email' => 'anna@example.com', 'password' => 'password'])->assertStatus(419);
        $this->assertGuest();
    }

    public function test_worker_api_does_not_need_csrf_but_needs_a_signature(): void
    {
        $this->app['env'] = 'production';
        $this->postJson('/api/worker/lease')->assertUnauthorized();
    }

    public function test_security_headers_are_set(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'same-origin');
        $this->assertStringContainsString("frame-ancestors 'none'", $this->get('/login')->headers->get('Content-Security-Policy'));
    }
}
