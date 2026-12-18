<?php

use App\Http\Controllers\Worker\WorkerApiController;
use App\Http\Middleware\VerifyWorkerSignature;
use Illuminate\Support\Facades\Route;

// Everything under /api/worker requires a signed request. Tested in WorkerRoutesTest.
Route::prefix('worker')->middleware(VerifyWorkerSignature::class)->group(function () {
    Route::post('lease', [WorkerApiController::class, 'lease']);
    Route::post('tasks/{task}/result', [WorkerApiController::class, 'result'])->whereUuid('task');
    Route::post('heartbeat', [WorkerApiController::class, 'heartbeat']);
});
