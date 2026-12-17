<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Department;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Checks task visibility and mutation policy rules from SRS and API > Roles and permissions.
 */
class TaskPolicyTest extends TestCase
{
    use RefreshDatabase;

    /** Verify task visibility and edit permissions for the documented user scopes. */
    public function test_task_visibility_and_edit_permissions_follow_user_scope(): void
    {
        $leader = User::factory()->create(['role' => Role::TeamLeader]);
        $department = Department::create(['name' => 'Design', 'leader_id' => $leader->id]);
        $assignee = User::factory()->create(['department_id' => $department->id, 'role' => Role::Employee]);
        $creator = User::factory()->create(['role' => Role::Employee]);
        $watcher = User::factory()->create(['role' => Role::Employee]);
        $otherLeader = User::factory()->create(['role' => Role::TeamLeader]);
        $outsider = User::factory()->create(['role' => Role::Employee]);
        $ceo = User::factory()->create(['role' => Role::Ceo]);
        $task = Task::create([
            'title' => 'Design campaign',
            'creator_id' => $creator->id,
            'assignee_id' => $assignee->id,
        ]);
        $task->watchers()->attach($watcher);

        self::assertTrue($creator->can('view', $task));
        self::assertTrue($assignee->can('view', $task));
        self::assertTrue($watcher->can('view', $task));
        self::assertFalse($watcher->can('update', $task));
        self::assertTrue($leader->can('view', $task));
        self::assertTrue($leader->can('update', $task));
        self::assertFalse($otherLeader->can('view', $task));
        self::assertFalse($outsider->can('view', $task));
        self::assertTrue($ceo->can('view', $task));
        self::assertTrue($ceo->can('update', $task));
    }
}
