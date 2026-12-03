<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_states', function (Blueprint $table) {
            $table->id();
            $table->string('task_key', 40)->unique();
            $table->string('name');
            $table->text('command')->nullable();
            $table->string('expression', 100);
            $table->string('timezone', 64)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('first_seen_at');
            $table->unsignedBigInteger('last_run_id')->nullable();
            $table->string('last_status', 16)->nullable();
            $table->timestamp('last_run_at')->nullable();
            $table->unsignedInteger('last_duration_ms')->nullable();
            $table->unsignedInteger('failure_streak')->default(0);
            $table->timestamp('last_failed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_states');
    }
};
