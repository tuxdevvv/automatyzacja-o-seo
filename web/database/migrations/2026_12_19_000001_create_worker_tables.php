<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Named worker_tasks: Laravel's own queue already uses "jobs".
        Schema::create('worker_tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 40);
            $table->string('site_alias', 40);
            $table->json('payload');
            $table->string('status', 10)->default('queued'); // queued | leased | done | failed
            $table->unsignedTinyInteger('attempt')->default(0);
            $table->timestamp('lease_until')->nullable();
            $table->json('result')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'lease_until', 'created_at']);
        });

        // Replay protection: each signed request's nonce is accepted once.
        Schema::create('worker_nonces', function (Blueprint $table) {
            $table->string('nonce', 36)->primary();
            $table->timestamp('created_at')->index();
        });

        Schema::create('worker_heartbeats', function (Blueprint $table) {
            $table->id();
            $table->string('version', 20);
            $table->timestamp('seen_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_heartbeats');
        Schema::dropIfExists('worker_nonces');
        Schema::dropIfExists('worker_tasks');
    }
};
