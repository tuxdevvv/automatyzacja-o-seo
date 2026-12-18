<?php

namespace Tests\Feature\Worker;

use App\Models\WorkerTask;
use App\Worker\Contracts;
use App\Worker\TaskQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class TaskQueueTest extends TestCase
{
    use RefreshDatabase, SignedRequests;

    private TaskQueue $queue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSecret();
        $this->queue = new TaskQueue;
    }

    private function done(int $attempt): array
    {
        return ['attempt' => $attempt, 'status' => 'done', 'data' => ['wp_version' => '7.2'], 'error' => null];
    }

    public function test_leased_job_matches_the_contract(): void
    {
        $task = $this->queue->enqueue('site.check', 'test-wordpress');
        $response = $this->signedPost('/api/worker/lease')->assertOk();

        $this->assertSame([], Contracts::jobErrors($response->getContent()));
        $response->assertJson(['id' => $task->id, 'type' => 'site.check', 'attempt' => 1, 'payload' => []]);
        $this->assertStringContainsString('"payload":{}', $response->getContent());
    }

    public function test_leased_task_is_not_handed_out_twice(): void
    {
        $this->queue->enqueue('site.check', 'test-wordpress');
        $this->signedPost('/api/worker/lease')->assertOk();
        $this->signedPost('/api/worker/lease')->assertNoContent();
    }

    public function test_unknown_task_type_cannot_be_queued(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->queue->enqueue('shell.exec', 'test-wordpress');
    }

    public function test_interrupted_task_returns_to_the_queue(): void
    {
        $task = $this->queue->enqueue('site.check', 'test-wordpress');
        $this->signedPost('/api/worker/lease')->assertOk();

        $this->travel(config('worker.lease_seconds') + 1)->seconds();

        $this->signedPost('/api/worker/lease')->assertOk()->assertJson(['id' => $task->id, 'attempt' => 2]);
    }

    public function test_result_from_an_expired_attempt_is_rejected(): void
    {
        $task = $this->queue->enqueue('site.check', 'test-wordpress');
        $this->signedPost('/api/worker/lease');
        $this->travel(config('worker.lease_seconds') + 1)->seconds();
        $this->signedPost('/api/worker/lease'); // attempt 2

        $this->signedPost("/api/worker/tasks/{$task->id}/result", $this->done(1))->assertStatus(409);
        $this->signedPost("/api/worker/tasks/{$task->id}/result", $this->done(2))->assertOk();
    }

    public function test_result_after_lease_ran_out_is_rejected(): void
    {
        $task = $this->queue->enqueue('site.check', 'test-wordpress');
        $this->signedPost('/api/worker/lease');
        $this->travel(config('worker.lease_seconds') + 1)->seconds();

        $this->signedPost("/api/worker/tasks/{$task->id}/result", $this->done(1))->assertStatus(409);
    }

    public function test_result_is_stored_once(): void
    {
        $task = $this->queue->enqueue('site.check', 'test-wordpress');
        $this->signedPost('/api/worker/lease');

        $this->signedPost("/api/worker/tasks/{$task->id}/result", $this->done(1))->assertOk();
        $this->signedPost("/api/worker/tasks/{$task->id}/result", $this->done(1))->assertStatus(409);

        $task->refresh();
        $this->assertSame('done', $task->status);
        $this->assertSame(['wp_version' => '7.2'], $task->result);
        $this->assertNotNull($task->finished_at);
    }

    public function test_result_outside_the_contract_is_rejected(): void
    {
        $task = $this->queue->enqueue('site.check', 'test-wordpress');
        $this->signedPost('/api/worker/lease');

        $bad = ['attempt' => 1, 'status' => 'done', 'data' => ['wp_version' => '<script>'], 'error' => null];
        $this->signedPost("/api/worker/tasks/{$task->id}/result", $bad)->assertStatus(422);
        $this->assertSame('leased', $task->refresh()->status);
    }

    public function test_failure_is_recorded(): void
    {
        $task = $this->queue->enqueue('site.check', 'test-wordpress');
        $this->signedPost('/api/worker/lease');
        $failed = ['attempt' => 1, 'status' => 'failed', 'data' => new \stdClass, 'error' => 'HostKeyMismatch'];

        $this->signedPost("/api/worker/tasks/{$task->id}/result", $failed)->assertOk();
        $this->assertSame('HostKeyMismatch', $task->refresh()->error);
    }

    public function test_task_gives_up_after_max_attempts(): void
    {
        $task = $this->queue->enqueue('site.check', 'test-wordpress');
        for ($i = 1; $i <= config('worker.max_attempts'); $i++) {
            $this->signedPost('/api/worker/lease')->assertOk()->assertJson(['attempt' => $i]);
            $this->travel(config('worker.lease_seconds') + 1)->seconds();
        }

        $this->signedPost('/api/worker/lease')->assertNoContent();
        $this->assertSame('failed', $task->refresh()->status);
    }

    public function test_heartbeat_is_recorded(): void
    {
        $this->signedPost('/api/worker/heartbeat', ['version' => '0.1.0'])->assertOk();
        $this->assertDatabaseHas('worker_heartbeats', ['version' => '0.1.0']);
        $this->signedPost('/api/worker/heartbeat', ['version' => '<b>'])->assertStatus(422);
    }
}
