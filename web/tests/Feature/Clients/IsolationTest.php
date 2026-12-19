<?php

namespace Tests\Feature\Clients;

use App\Models\Client;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkerTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Stage 7 gate: client A is refused client B's data on every route. */
class IsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;

    private Site $siteA;

    private Site $siteB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siteA = Site::factory()->create(['domain' => 'firma-a.test', 'alias' => 'firma-a']);
        $this->siteB = Site::factory()->create(['domain' => 'firma-b.test', 'alias' => 'firma-b']);
        $this->userA = User::factory()->create(['client_id' => $this->siteA->client_id]);
        WorkerTask::create(['type' => 'site.check', 'site_alias' => 'firma-b', 'payload' => [],
            'status' => 'done', 'result' => ['wp_version' => '6.9.9'], 'finished_at' => now()]);
    }

    public function test_client_sees_only_own_sites_on_the_dashboard(): void
    {
        $this->actingAs($this->userA)->get('/klient')->assertOk()
            ->assertSee('firma-a.test')->assertDontSee('firma-b.test');
    }

    public function test_client_cannot_open_another_clients_site(): void
    {
        $this->actingAs($this->userA)->get("/klient/strony/{$this->siteB->id}")->assertNotFound()
            ->assertDontSee('firma-b.test')->assertDontSee('6.9.9');
        $this->assertDatabaseHas('audit_log', ['action' => 'access.denied', 'subject_id' => $this->siteB->id, 'user_id' => $this->userA->id]);
    }

    public function test_client_can_open_own_site(): void
    {
        $this->actingAs($this->userA)->get("/klient/strony/{$this->siteA->id}")->assertOk()->assertSee('firma-a.test');
    }

    public function test_client_without_assigned_client_sees_nothing(): void
    {
        $orphan = User::factory()->create(['client_id' => null]);
        $this->actingAs($orphan)->get('/klient')->assertOk()->assertDontSee('firma-');
        $this->actingAs($orphan)->get("/klient/strony/{$this->siteA->id}")->assertNotFound();
    }

    /** Walks every registered route that takes a client or a site, with B's ids. */
    public function test_every_route_with_client_or_site_refuses_client_a(): void
    {
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            $params = $route->parameterNames();
            if (! array_intersect($params, ['client', 'site'])) {
                continue;
            }
            $uri = '/'.ltrim(str_replace(['{client}', '{site}'], [$this->siteB->client_id, $this->siteB->id], $route->uri()), '/');
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $status = $this->actingAs($this->userA)->call($method, $uri)->getStatusCode();
                $this->assertContains($status, [403, 404], "$method $uri returned $status");
                $checked++;
            }
        }
        $this->assertGreaterThanOrEqual(5, $checked);
        $this->assertSame(0, WorkerTask::where('site_alias', 'firma-b')->where('status', 'queued')->count());
        $this->assertSame(2, Site::count());
    }

    public function test_client_cannot_reach_admin_lists(): void
    {
        foreach (['/admin/klienci', '/admin/dziennik'] as $uri) {
            $this->actingAs($this->userA)->get($uri)->assertForbidden();
        }
        $this->actingAs($this->userA)->post('/admin/klienci', ['name' => 'X'])->assertForbidden();
        $this->assertSame(2, Client::count());
    }
}
