<?php

namespace App\Http\Controllers\Admin;

use App\Models\WorkerTask;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController
{
    /** A worker silent for longer than this is shown as offline (plan: alarm after 15 min). */
    public const OFFLINE_AFTER_MINUTES = 15;

    public function __invoke(): View
    {
        $heartbeat = DB::table('worker_heartbeats')->orderByDesc('seen_at')->first();
        $seenAt = $heartbeat ? \Illuminate\Support\Carbon::parse($heartbeat->seen_at) : null;

        return view('admin.dashboard', [
            'workerOnline' => $seenAt !== null && $seenAt->gt(now()->subMinutes(self::OFFLINE_AFTER_MINUTES)),
            'workerSeenAt' => $seenAt,
            'workerVersion' => $heartbeat?->version,
            'queued' => WorkerTask::whereIn('status', ['queued', 'leased'])->count(),
            'failed24h' => WorkerTask::where('status', 'failed')->where('updated_at', '>', now()->subDay())->count(),
            'tasks' => WorkerTask::latest()->limit(10)->get(),
            'clients' => \App\Models\Client::count(),
            'sites' => \App\Models\Site::count(),
            'workerSecretSet' => strlen((string) config('worker.secret')) >= 32,
        ]);
    }
}
