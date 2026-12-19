<?php

namespace Tests\Feature\Clients;

use App\Http\Controllers\Admin\ClientController;
use App\Models\Client;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkerTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminClientsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->withTwoFactor()->create();
    }

    public function test_admin_adds_client_site_and_account(): void
    {
        $this->actingAs($this->admin)->post('/admin/klienci', ['name' => 'Piekarnia Kowalski'])->assertRedirect();
        $client = Client::sole();

        $this->post("/admin/klienci/{$client->id}/strony", ['domain' => 'https://www.Piekarnia-Kowalski.pl/kontakt', 'alias' => '', 'platform' => 'wordpress'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $site = Site::sole();
        $this->assertSame('www.piekarnia-kowalski.pl', $site->domain);
        $this->assertSame('piekarnia-kowalski-pl', $site->alias);

        $this->post("/admin/klienci/{$client->id}/konta", ['name' => 'Jan', 'email' => 'jan@piekarnia.test',
            'password' => 'dlugie-haslo-123', 'password_confirmation' => 'dlugie-haslo-123'])->assertSessionHasNoErrors();
        $user = User::where('email', 'jan@piekarnia.test')->sole();
        $this->assertSame('client', $user->role);
        $this->assertSame($client->id, $user->client_id);
        $this->assertTrue(Hash::check('dlugie-haslo-123', $user->password));

        $this->get("/admin/klienci/{$client->id}")->assertOk()->assertSee('www.piekarnia-kowalski.pl')->assertSee('jan@piekarnia.test');
        $this->get('/admin/klienci')->assertOk()->assertSee('Piekarnia Kowalski');

        $actions = \App\Models\AuditEntry::pluck('action')->all();
        $this->assertSame(['client.created', 'site.created', 'user.created'], $actions);
        $this->assertStringNotContainsString('dlugie-haslo-123', \App\Models\AuditEntry::all()->toJson());
    }

    public function test_check_now_queues_a_site_check_and_logs_it(): void
    {
        $site = Site::factory()->create(['alias' => 'moja-strona']);
        $this->actingAs($this->admin)->post("/admin/strony/{$site->id}/sprawdz")->assertRedirect();

        $task = WorkerTask::sole();
        $this->assertSame(['site.check', 'moja-strona', 'queued'], [$task->type, $task->site_alias, $task->status]);
        $this->assertDatabaseHas('audit_log', ['action' => 'site.check', 'subject_id' => $site->id]);
        $this->get('/admin')->assertSee('moja-strona');
    }

    public function test_bad_domain_alias_and_duplicates_are_rejected(): void
    {
        $client = Client::factory()->create();
        Site::factory()->create(['domain' => 'zajeta.pl', 'alias' => 'zajeta']);
        $this->actingAs($this->admin);

        foreach ([
            ['domain' => 'nie domena', 'alias' => ''],
            ['domain' => 'zajeta.pl', 'alias' => 'inna'],
            ['domain' => 'wolna.pl', 'alias' => 'zajeta'],
            ['domain' => 'wolna.pl', 'alias' => 'Zły_Skrót!'],
            ['domain' => 'wolna.pl', 'alias' => '', 'platform' => 'joomla'],
        ] as $input) {
            $this->post("/admin/klienci/{$client->id}/strony", $input + ['platform' => 'wordpress'])->assertSessionHasErrors();
        }
        $this->assertSame(1, Site::count());
    }

    public function test_client_password_must_be_long(): void
    {
        $client = Client::factory()->create();
        $this->actingAs($this->admin)->post("/admin/klienci/{$client->id}/konta", ['name' => 'A', 'email' => 'a@b.test',
            'password' => 'krotkie', 'password_confirmation' => 'krotkie'])->assertSessionHasErrors('password');
    }

    public function test_admin_pages_need_confirmed_2fa(): void
    {
        $plain = User::factory()->admin()->create();
        $this->actingAs($plain)->get('/admin/klienci')->assertRedirect(route('admin.two-factor'));
    }

    public function test_alias_is_derived_from_domain(): void
    {
        $this->assertSame('sklep-example-com', ClientController::aliasFor('www.sklep.example.com'));
        $this->assertSame('przyklad.pl', ClientController::normalizeDomain('HTTPS://Przyklad.pl/'));
    }
}
