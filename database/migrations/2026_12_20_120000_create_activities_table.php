<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Create task history storage from Database > Schema: content around a task. */
return new class extends Migration
{
    /** Create append-only task activity records. */
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('type', 40);
            $table->json('data')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['task_id', 'created_at'], 'idx_activities_task');
        });
    }

    /** Remove activity storage. */
    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
