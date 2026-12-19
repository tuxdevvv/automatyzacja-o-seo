<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_cannot_open_admin_pages(): void
    {
        $client = User::factory()->create();
        $this->actingAs($client)->get('/admin')->assertForbidden();
        $this->actingAs($client)->get('/admin/bezpieczenstwo')->assertForbidden();
    }

    public function test_admin_cannot_open_client_pages(): void
    {
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create())->get('/klient')->assertForbidden();
    }

    public function test_admin_without_2fa_is_sent_to_setup(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin')->assertRedirect(route('admin.two-factor'));
        $this->actingAs($admin)->get('/admin/bezpieczenstwo')->assertOk()->assertSee('Włącz kod z telefonu');
    }

    public function test_admin_with_2fa_must_pass_the_code_challenge(): void
    {
        $secret = 'JBSWY3DPEHPK3PXP';
        User::factory()->admin()->withTwoFactor($secret)->create(['email' => 'admin@example.com']);

        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        $this->post('/two-factor-challenge', ['code' => '000000'])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        $this->post('/two-factor-challenge', ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertRedirect('/panel');
        $this->assertAuthenticated();
        $this->get('/panel')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk()->assertSee('Worker w domu');
    }

    public function test_recovery_code_works_once(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create(['email' => 'admin@example.com']);

        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password']);
        $this->post('/two-factor-challenge', ['recovery_code' => 'recovery-code-one'])->assertRedirect('/panel');
        $this->assertNotContains('recovery-code-one', $admin->fresh()->recoveryCodes());
    }

    public function test_admin_can_set_up_2fa_end_to_end(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

        $this->post('/user/two-factor-authentication')->assertRedirect();
        $admin->refresh();
        $this->assertNotNull($admin->two_factor_secret);
        $this->get('/admin/bezpieczenstwo')->assertOk()->assertSee('<svg', false)
            ->assertSee('href="otpauth://totp/', false)
            ->assertSee(substr(decrypt($admin->two_factor_secret), 0, 4));

        $code = (new Google2FA)->getCurrentOtp(decrypt($admin->two_factor_secret));
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $code])->assertRedirect();
        $this->assertTrue($admin->fresh()->hasConfirmedTwoFactor());

        $this->get('/admin')->assertOk();
    }

    public function test_enabling_2fa_requires_a_fresh_password(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/user/two-factor-authentication')->assertRedirect('/user/confirm-password');
    }

    public function test_dashboard_shows_worker_offline_without_heartbeat(): void
    {
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create())
            ->get('/admin')->assertOk()->assertSee('Offline')->assertSee('WORKER_SECRET');
    }

    public function test_dashboard_speaks_polish_about_the_worker(): void
    {
        \Illuminate\Support\Facades\DB::table('worker_heartbeats')->insert(['version' => '0.1.0', 'seen_at' => now()->subSeconds(40)]);
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create())
            ->get('/admin')->assertOk()->assertSee('Online')->assertSee('sekund temu');
    }
}
