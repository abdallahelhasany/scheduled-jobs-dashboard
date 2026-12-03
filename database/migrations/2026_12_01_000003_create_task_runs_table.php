<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_runs', function (Blueprint $table) {
            $table->id();
            $table->string('task_key', 40);
            $table->string('trigger', 16);
            $table->string('status', 16);
            $table->smallInteger('exit_code')->nullable();
            $table->longText('output')->nullable();
            $table->boolean('output_truncated')->default(false);
            // Set when the run is queued or recorded; the ordering and retention clock.
            $table->timestamp('occurred_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedBigInteger('rerun_of_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note', 200)->nullable();
            $table->timestamps();

            $table->index(['task_key', 'occurred_at']);
            $table->index(['status', 'occurred_at']);
            $table->index('rerun_of_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_runs');
    }
};
