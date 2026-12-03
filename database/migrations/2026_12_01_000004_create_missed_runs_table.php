<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('missed_runs', function (Blueprint $table) {
            $table->id();
            $table->string('task_key', 40);
            $table->timestamp('due_at');
            $table->timestamp('detected_at');
            $table->timestamps();

            $table->unique(['task_key', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('missed_runs');
    }
};
