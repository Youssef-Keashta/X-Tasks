<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Check task CRUD endpoints, scopes, validation, and authorization from SRS and API > Tasks. */
class TaskEndpointsTest extends TestCase
{
    use RefreshDatabase;

    /** Verify task creation defaults and creator assignment. */
    public function test_create_task_uses_authenticated_creator_and_defaults(): void
    {
        $creator = User::factory()->create(['role' => Role::Employee]);

        $this->actingAs($creator)->postJson('/api/v1/tasks', [
            'title' => 'Personal task',
            'assignee_id' => $creator->id,
        ])->assertCreated()
            ->assertJsonPath('data.creator.id', $creator->id)
            ->assertJsonPath('data.assignee.id', $creator->id)
            ->assertJsonPath('data.priority', 'medium')
            ->assertJsonPath('data.repeat', 'never');

        self::assertDatabaseHas('tasks', [
            'creator_id' => $creator->id,
            'assignee_id' => $creator->id,
            'due_date' => null,
        ]);
    }

    /** Verify task scopes separate personal tasks and return pagination metadata. */
    public function test_task_scopes_exclude_personal_tasks_and_paginate(): void
    {
        $user = User::factory()->create(['role' => Role::Employee]);
        $other = User::factory()->create(['role' => Role::Employee]);
        Task::create(['title' => 'Assigned to me', 'creator_id' => $other->id, 'assignee_id' => $user->id]);
        Task::create(['title' => 'Personal', 'creator_id' => $user->id, 'assignee_id' => $user->id]);

        $this->actingAs($user)->getJson('/api/v1/tasks?scope=mine&per_page=1')->assertOk()
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Assigned to me');

        $this->actingAs($user)->getJson('/api/v1/tasks?scope=personal')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Personal');
    }

    /** Verify invalid task payloads and unsupported list scopes return validation envelopes. */
    public function test_task_endpoints_validate_input(): void
    {
        $user = User::factory()->create(['role' => Role::Employee]);

        $this->actingAs($user)->postJson('/api/v1/tasks', ['title' => str_repeat('x', 201), 'assignee_id' => 9999])
            ->assertUnprocessable()->assertJsonPath('code', 'validation_failed');
        $this->actingAs($user)->getJson('/api/v1/tasks?scope=unknown')
            ->assertUnprocessable()->assertJsonPath('code', 'validation_failed');
    }

    /** Verify task edits, stale-write conflicts, hidden task responses, and soft deletion. */
    public function test_task_update_delete_and_visibility_rules(): void
    {
        $creator = User::factory()->create(['role' => Role::Employee]);
        $assignee = User::factory()->create(['role' => Role::Employee]);
        $outsider = User::factory()->create(['role' => Role::Employee]);
        $unrelated = User::factory()->create(['role' => Role::Employee]);
        $watcher = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Initial', 'creator_id' => $creator->id, 'assignee_id' => $assignee->id]);
        $task->watchers()->attach($watcher);
        $updatedAt = $task->fresh()->updated_at->toISOString();

        Carbon::setTestNow(now()->addSecond());
        $this->actingAs($creator)->patchJson('/api/v1/tasks/'.$task->id, [
            'updated_at' => $updatedAt,
            'title' => 'Updated',
            'due_date' => '2026-12-20',
            'assignee_id' => $outsider->id,
        ])->assertOk()->assertJsonPath('data.title', 'Updated');
        self::assertDatabaseHas('tasks', ['id' => $task->id, 'assignee_id' => $outsider->id]);
        Carbon::setTestNow();

        $this->actingAs($creator)->patchJson('/api/v1/tasks/'.$task->id, [
            'updated_at' => $updatedAt,
            'title' => 'Stale update',
        ])->assertStatus(409);

        $this->actingAs($unrelated)->getJson('/api/v1/tasks/'.$task->id)->assertNotFound();
        $this->actingAs($unrelated)->deleteJson('/api/v1/tasks/'.$task->id)->assertNotFound();
        $this->actingAs($watcher)->deleteJson('/api/v1/tasks/'.$task->id)->assertForbidden();
        $this->actingAs($creator)->deleteJson('/api/v1/tasks/'.$task->id)->assertOk();
        self::assertSoftDeleted($task);
    }
}
