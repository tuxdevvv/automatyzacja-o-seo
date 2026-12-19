<?php

namespace Tests\Feature\Clients;

use App\Models\AuditEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_logins_and_failures_are_logged_without_passwords(): void
    {
        $user = User::factory()->create(['email' => 'k@firma.test', 'password' => 'poprawne-haslo-1']);

        $this->post('/login', ['email' => 'k@firma.test', 'password' => 'zle-haslo-xyz']);
        $this->post('/login', ['email' => 'k@firma.test', 'password' => 'poprawne-haslo-1']);
        $this->post('/logout');

        $this->assertSame(['login.failed', 'login', 'logout'], AuditEntry::orderBy('id')->pluck('action')->all());
        $this->assertSame($user->id, AuditEntry::where('action', 'login')->value('user_id'));
        $json = AuditEntry::all()->toJson();
        $this->assertStringNotContainsString('zle-haslo-xyz', $json);
        $this->assertStringNotContainsString('poprawne-haslo-1', $json);
    }

    public function test_admin_sees_the_log(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create();
        \App\Support\Audit::record('client.created', details: ['name' => 'Testowa Firma'], user: $admin);

        $this->actingAs($admin)->get('/admin/dziennik')->assertOk()->assertSee('Nowy klient')->assertSee('Testowa Firma');
    }
}
