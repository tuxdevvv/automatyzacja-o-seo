<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallTest extends TestCase
{
    use RefreshDatabase;

    private string $token = 'install-token-for-tests-0123456789abcdef';

    public function test_installer_is_hidden_without_a_token(): void
    {
        config(['panel.install_token' => '']);
        $this->get('/instalacja/anything')->assertNotFound();
    }

    public function test_installer_is_hidden_with_a_wrong_or_short_token(): void
    {
        config(['panel.install_token' => $this->token]);
        $this->get('/instalacja/wrong-token-0123456789abcdef-0123456')->assertNotFound();
        config(['panel.install_token' => 'short']);
        $this->get('/instalacja/short')->assertNotFound();
    }

    public function test_installer_creates_the_first_admin_once(): void
    {
        config(['panel.install_token' => $this->token]);
        $this->get("/instalacja/{$this->token}")->assertOk()->assertSee('połączono')->assertSee('Krok 2');

        $form = ['name' => 'Właściciel', 'email' => 'owner@example.com', 'password' => 'bardzo-dlugie-haslo', 'password_confirmation' => 'bardzo-dlugie-haslo'];
        $this->post("/instalacja/{$this->token}/admin", $form)->assertRedirect('/login');
        $this->assertSame('admin', User::where('email', 'owner@example.com')->value('role'));

        $this->post("/instalacja/{$this->token}/admin", [...$form, 'email' => 'second@example.com'])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'second@example.com']);
    }

    public function test_installer_requires_a_strong_password(): void
    {
        config(['panel.install_token' => $this->token]);
        $this->post("/instalacja/{$this->token}/admin", ['name' => 'X', 'email' => 'x@example.com', 'password' => 'krotkie', 'password_confirmation' => 'krotkie'])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_installer_runs_migrations(): void
    {
        config(['panel.install_token' => $this->token]);
        $this->post("/instalacja/{$this->token}/migracje")->assertRedirect();
    }

    public function test_admin_form_waits_for_migrations(): void
    {
        config(['panel.install_token' => $this->token]);
        \Illuminate\Support\Facades\DB::table('migrations')->where('migration', 'like', '%add_role_to_users%')->delete();

        $this->get("/instalacja/{$this->token}")->assertOk()->assertSee('Do wykonania: 1')->assertDontSee('Krok 2');
    }

    public function test_database_error_names_the_cause_without_password(): void
    {
        config(['database.connections.'.config('database.default').'.database' => 'x_db',
            'database.connections.'.config('database.default').'.username' => 'x_user']);
        $error = new \PDOException("SQLSTATE[HY000] [1045] Access denied for user 'x_user'@'localhost' (using password: YES)");

        $text = \App\Http\Controllers\InstallController::describeDbError($error);

        $this->assertStringContainsString('zły użytkownik albo hasło (kod 1045)', $text);
        $this->assertStringContainsString('x_user', $text);
    }
}
