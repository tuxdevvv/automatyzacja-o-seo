<?php

namespace App\Http\Controllers\Worker;

use App\Models\WorkerTask;
use App\Worker\Contracts;
use App\Worker\TaskQueue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class WorkerApiController
{
    public function lease(TaskQueue $queue): Response|JsonResponse
    {
        $task = $queue->lease();
        if ($task === null) {
            return response()->noContent();
        }

        $json = $task->toJobJson();
        if (($errors = Contracts::jobErrors($json)) !== []) {
            // Never hand the worker something outside the contract.
            $task->update(['status' => 'failed', 'error' => 'contract: '.$errors[0], 'finished_at' => now()]);

            return response()->noContent();
        }

        return response($json, 200, ['Content-Type' => 'application/json']);
    }

    public function result(Request $request, TaskQueue $queue, string $task): JsonResponse
    {
        $model = WorkerTask::find($task);
        if ($model === null) {
            return response()->json(['error' => 'not found'], 404);
        }
        if (Contracts::resultErrors($model->type, $request->getContent()) !== []) {
            return response()->json(['error' => 'result violates contract'], 422);
        }
        if (! $queue->complete($model->id, $request->json()->all())) {
            return response()->json(['error' => 'stale or duplicate result'], 409);
        }

        return response()->json(['ok' => true]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $version = (string) $request->json('version', '');
        if (! preg_match('/^[0-9A-Za-z.+-]{1,20}$/', $version)) {
            return response()->json(['error' => 'invalid version'], 422);
        }
        DB::table('worker_heartbeats')->insert(['version' => $version, 'seen_at' => now()]);
        DB::table('worker_heartbeats')->where('seen_at', '<', now()->subDays(2))->delete();

        return response()->json(['ok' => true]);
    }
}
