<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_polish_and_not_indexed(): void
    {
        $this->get('/login')->assertOk()->assertSee('Zaloguj się')->assertSee('noindex', false);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/panel');
        foreach (['/panel', '/admin', '/klient', '/admin/bezpieczenstwo'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_client_logs_in_and_lands_on_client_start(): void
    {
        $user = User::factory()->create(['email' => 'anna@example.com']);

        $this->post('/login', ['email' => 'anna@example.com', 'password' => 'password'])->assertRedirect('/panel');
        $this->assertAuthenticatedAs($user);
        $this->get('/panel')->assertRedirect(route('client.dashboard'));
        $this->get('/klient')->assertOk()->assertSee('Dzień dobry');
    }

    public function test_wrong_password_is_refused_in_polish(): void
    {
        User::factory()->create(['email' => 'anna@example.com']);

        $this->from('/login')->post('/login', ['email' => 'anna@example.com', 'password' => 'zle-haslo'])
            ->assertRedirect('/login')->assertSessionHasErrors(['email' => 'Nieprawidłowy e-mail lub hasło.']);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        User::factory()->create(['email' => 'anna@example.com']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'anna@example.com', 'password' => 'zle-haslo']);
        }

        // Even the right password is refused while the limit holds.
        $this->post('/login', ['email' => 'anna@example.com', 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
        RateLimiter::clear('anna@example.com|127.0.0.1');
    }

    public function test_session_id_changes_on_login(): void
    {
        User::factory()->create(['email' => 'anna@example.com']);
        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['email' => 'anna@example.com', 'password' => 'password']);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_passwords_are_hashed_with_argon2id(): void
    {
        $user = User::factory()->create(['password' => 'bardzo-dlugie-haslo-123']);
        $this->assertStringStartsWith('$argon2id$', $user->password);
        $this->assertTrue(Hash::check('bardzo-dlugie-haslo-123', $user->password));
    }

    public function test_self_registration_and_email_reset_are_off(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'x@example.com'])->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_new_users_default_to_the_client_role(): void
    {
        $user = User::create(['name' => 'X', 'email' => 'x@example.com', 'password' => 'bardzo-dlugie-haslo-123']);
        $this->assertSame('client', $user->fresh()->role);
    }
}
