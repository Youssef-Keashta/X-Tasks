<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Create editable task comments from Database > Schema: content around a task. */
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->text('body');
            $table->softDeletes();
            $table->timestamps();
            $table->index(['task_id', 'created_at'], 'idx_comments_task');
        });
    }

    /** Remove the comments table when rolling back P4.1. */
    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
