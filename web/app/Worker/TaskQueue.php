<?php

namespace App\Worker;

use App\Models\WorkerTask;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The panel side of the job queue. Leases expire, so a task held by a worker
 * that died goes back to the queue; after max_attempts it is marked failed.
 */
class TaskQueue
{
    public function enqueue(string $type, string $siteAlias): WorkerTask
    {
        if (! in_array($type, WorkerTask::TYPES, true)) {
            throw new InvalidArgumentException("Unknown task type: $type");
        }

        return WorkerTask::create(['type' => $type, 'site_alias' => $siteAlias, 'payload' => []]);
    }

    public function lease(): ?WorkerTask
    {
        return DB::transaction(function () {
            $now = now();
            $maxAttempts = config('worker.max_attempts');

            // Leases that ran out on the final attempt: give up instead of retrying forever.
            WorkerTask::where('status', 'leased')
                ->where('lease_until', '<', $now)
                ->where('attempt', '>=', $maxAttempts)
                ->update(['status' => 'failed', 'error' => 'lease expired on final attempt', 'finished_at' => $now]);

            $task = WorkerTask::where(fn ($q) => $q
                ->where('status', 'queued')
                ->orWhere(fn ($q) => $q->where('status', 'leased')->where('lease_until', '<', $now)))
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();

            if ($task === null) {
                return null;
            }

            $task->update([
                'status' => 'leased',
                'attempt' => $task->attempt + 1,
                'lease_until' => $now->copy()->addSeconds(config('worker.lease_seconds')),
            ]);

            return $task;
        });
    }

    /**
     * Records a worker's result. Returns false when it does not belong to the current lease
     * (already finished, re-leased to a newer attempt, or the lease ran out).
     */
    public function complete(string $taskId, array $result): bool
    {
        return DB::transaction(function () use ($taskId, $result) {
            $task = WorkerTask::whereKey($taskId)->lockForUpdate()->first();
            if ($task === null || $task->status !== 'leased' || $task->attempt !== $result['attempt']
                || $task->lease_until->isPast()) {
                return false;
            }

            $task->update([
                'status' => $result['status'],
                'result' => $result['status'] === 'done' ? $result['data'] : null,
                'error' => $result['error'],
                'lease_until' => null,
                'finished_at' => now(),
            ]);

            return true;
        });
    }
}
