<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the P2 task schema from Database > Schema: tasks.
 */
return new class extends Migration
{
    /**
     * Create clients, projects, tasks, subtasks, and task watchers.
     */
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->foreignId('client_id')->nullable()->constrained();
            $table->timestamps();
        });

        Schema::create('tasks', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 10)->default('single');
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('todo');
            $table->string('priority', 10)->default('medium');
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->foreignId('project_id')->nullable()->constrained();
            $table->foreignId('client_id')->nullable()->constrained();
            $table->foreignId('creator_id')->constrained('users');
            $table->foreignId('assignee_id')->nullable()->constrained('users');
            $table->boolean('needs_review')->default(true);
            $table->unsignedTinyInteger('heads_up_days')->nullable();
            $table->string('repeat_rule', 20)->default('never');
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->unsignedSmallInteger('reopened_count')->default(0);
            $table->softDeletes();
            $table->timestamps();
            $table->index(['assignee_id', 'status', 'due_date'], 'idx_tasks_assignee');
            $table->index(['creator_id', 'status', 'due_date'], 'idx_tasks_creator');
            $table->index(['status', 'due_date'], 'idx_tasks_status_due');
            $table->index('project_id', 'idx_tasks_project');
            $table->foreign('project_id')->references('id')->on('projects');
            $table->foreign('client_id')->references('id')->on('clients');
            $table->foreign('creator_id')->references('id')->on('users');
            $table->foreign('assignee_id')->references('id')->on('users');
            $table->foreign('approved_by')->references('id')->on('users');
        });

        Schema::create('subtasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('stage_id')->nullable();
            $table->string('title', 200);
            $table->boolean('is_done')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->index(['task_id', 'position'], 'idx_subtasks_task');
            $table->index('stage_id', 'idx_subtasks_stage');
        });

        Schema::create('task_watchers', function (Blueprint $table): void {
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['task_id', 'user_id']);
            $table->index('user_id', 'idx_watchers_user');
        });
    }

    /**
     * Drop P2 tables in foreign-key dependency order.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_watchers');
        Schema::dropIfExists('subtasks');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('clients');
    }
};
