<?php

use App\Models\WorkerTask;
use App\Worker\TaskQueue;
use Illuminate\Support\Facades\Artisan;

Artisan::command('worker:enqueue {type} {site_alias}', function (TaskQueue $queue) {
    $this->line($queue->enqueue($this->argument('type'), $this->argument('site_alias'))->id);
})->purpose('Queue a task for the home worker and print its id');

Artisan::command('worker:show {id}', function () {
    $task = WorkerTask::findOrFail($this->argument('id'));
    $this->line(json_encode($task->only(['id', 'type', 'site_alias', 'status', 'attempt', 'result', 'error']), JSON_UNESCAPED_SLASHES));
})->purpose('Print a task with its status and result');
