<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Default is the least privileged role; admins are created on purpose.
            $table->string('role', 10)->default('client')->after('password');
            // Owner of client accounts; the clients table arrives in stage 7.
            $table->unsignedBigInteger('client_id')->nullable()->after('role')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'client_id']);
        });
    }
};
