<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Create private file metadata from Database > Schema: content around a task. */
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            // Stages are introduced in P8.1, so add this foreign key there.
            $table->unsignedBigInteger('stage_id')->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->string('disk', 20)->default('private');
            $table->string('path', 255);
            $table->string('file_name', 255);
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->timestamp('created_at')->nullable();
            $table->index('task_id', 'idx_attachments_task');
            $table->index('stage_id', 'idx_attachments_stage');
        });
    }

    /** Remove attachment metadata when rolling back P4.2. */
    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
