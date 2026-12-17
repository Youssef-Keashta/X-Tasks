<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Department;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    /** Verify assigned and team scopes return only matching non-personal tasks. */
    public function test_assigned_and_team_scopes_filter_tasks(): void
    {
        $leader = User::factory()->create(['role' => Role::TeamLeader]);
        $department = Department::create(['name' => 'Design', 'leader_id' => $leader->id]);
        $member = User::factory()->create(['role' => Role::Employee, 'department_id' => $department->id]);
        $creator = User::factory()->create(['role' => Role::Employee]);
        Task::create(['title' => 'Assigned out', 'creator_id' => $creator->id, 'assignee_id' => $member->id]);
        Task::create(['title' => 'Personal', 'creator_id' => $leader->id, 'assignee_id' => $leader->id]);

        $this->actingAs($creator)->getJson('/api/v1/tasks?scope=assigned')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.title', 'Assigned out');
        $this->actingAs($leader)->getJson('/api/v1/tasks?scope=team')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.title', 'Assigned out');
    }

    /** Verify task list query count stays bounded as result count grows. */
    public function test_task_list_eager_loads_resource_relations(): void
    {
        $user = User::factory()->create(['role' => Role::Employee]);
        foreach (range(1, 3) as $index) {
            Task::create(['title' => "Task {$index}", 'creator_id' => $user->id, 'assignee_id' => $user->id]);
        }
        $queries = 0;
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            if (str_starts_with(strtolower($query->sql), 'select')) {
                $queries++;
            }
        });

        $this->actingAs($user)->getJson('/api/v1/tasks?scope=personal')->assertOk();

        self::assertLessThanOrEqual(10, $queries);
    }

    /** Verify date order uses existing start_date during partial updates. */
    public function test_due_date_cannot_precede_existing_start_date_on_partial_update(): void
    {
        $creator = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create([
            'title' => 'Dated task', 'creator_id' => $creator->id, 'assignee_id' => $creator->id,
            'start_date' => '2026-12-20', 'due_date' => '2026-12-25',
        ]);

        $this->actingAs($creator)->patchJson("/api/v1/tasks/{$task->id}", [
            'updated_at' => $task->updated_at->toISOString(), 'due_date' => '2026-12-19',
        ])->assertUnprocessable()->assertJsonPath('code', 'validation_failed');
    }

    /** Verify changing only start_date cannot move it past the stored due date. */
    public function test_start_date_cannot_follow_existing_due_date_on_partial_update(): void
    {
        $creator = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create([
            'title' => 'Dated task', 'creator_id' => $creator->id, 'assignee_id' => $creator->id,
            'start_date' => '2026-12-20', 'due_date' => '2026-12-25',
        ]);

        $this->actingAs($creator)->patchJson("/api/v1/tasks/{$task->id}", [
            'updated_at' => $task->updated_at->toISOString(), 'start_date' => '2026-12-26',
        ])->assertUnprocessable()->assertJsonPath('code', 'validation_failed');
    }

    /** Verify nullable effective due dates do not fail date ordering validation. */
    public function test_start_date_update_is_allowed_when_due_date_is_null(): void
    {
        $creator = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create([
            'title' => 'Undated task', 'creator_id' => $creator->id, 'assignee_id' => $creator->id,
            'due_date' => null,
        ]);

        $this->actingAs($creator)->patchJson("/api/v1/tasks/{$task->id}", [
            'updated_at' => $task->updated_at->toISOString(), 'start_date' => '2026-12-26',
        ])->assertOk()->assertJsonPath('data.start_date', '2026-12-26');
    }

    /** Verify clients can clear an existing due date. */
    public function test_due_date_can_be_cleared(): void
    {
        $creator = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create([
            'title' => 'Dated task', 'creator_id' => $creator->id, 'assignee_id' => $creator->id,
            'start_date' => '2026-12-20', 'due_date' => '2026-12-25',
        ]);

        $this->actingAs($creator)->patchJson("/api/v1/tasks/{$task->id}", [
            'updated_at' => $task->updated_at->toISOString(), 'due_date' => null,
        ])->assertOk()->assertJsonPath('data.due_date', null);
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
