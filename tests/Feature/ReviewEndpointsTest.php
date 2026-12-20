<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TaskStatus;
use App\Models\Activity;
use App\Models\Department;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Verify review transitions from SRS and API > API reference > 4 Review actions. */
class ReviewEndpointsTest extends TestCase
{
    use RefreshDatabase;

    /** Verify submit, request-changes, resubmit, approve, idempotency, and activity history. */
    public function test_review_flow_and_repeated_actions_record_activities(): void
    {
        [$task, $assignee, $leader] = $this->teamTask();

        $this->actingAs($assignee)->postJson("/api/v1/tasks/{$task->id}/submit")->assertOk();
        $this->actingAs($assignee)->postJson("/api/v1/tasks/{$task->id}/submit")->assertOk();
        $this->actingAs($leader)->postJson("/api/v1/tasks/{$task->id}/request-changes", ['comment' => 'Please revise'])->assertOk();
        $this->actingAs($leader)->postJson("/api/v1/tasks/{$task->id}/request-changes", ['comment' => 'Please revise'])->assertOk();
        $this->actingAs($assignee)->postJson("/api/v1/tasks/{$task->id}/submit")->assertOk();
        $this->actingAs($leader)->postJson("/api/v1/tasks/{$task->id}/approve")->assertOk();
        $this->actingAs($leader)->postJson("/api/v1/tasks/{$task->id}/approve")->assertOk();

        self::assertSame(TaskStatus::Done, $task->fresh()->status);
        self::assertSame(4, Activity::where('task_id', $task->id)->count());
        self::assertDatabaseHas('activities', ['task_id' => $task->id, 'type' => 'changes_requested']);
    }

    /** Verify invalid transitions, note validation, reopen, and employee approval denial. */
    public function test_review_rejects_invalid_actions_and_allows_authorized_reopen(): void
    {
        [$task, $assignee, $leader] = $this->teamTask();
        $this->actingAs($assignee)->postJson("/api/v1/tasks/{$task->id}/approve")->assertForbidden()->assertJsonPath('code', 'forbidden');
        $this->actingAs($leader)->postJson("/api/v1/tasks/{$task->id}/approve")->assertStatus(409)->assertJsonPath('code', 'invalid_transition');
        $this->actingAs($assignee)->postJson("/api/v1/tasks/{$task->id}/submit")->assertOk();
        $this->actingAs($leader)->postJson("/api/v1/tasks/{$task->id}/approve")->assertOk();
        $this->actingAs($leader)->postJson("/api/v1/tasks/{$task->id}/reopen", ['reason' => 'New information'])->assertOk();
        $this->actingAs($leader)->postJson("/api/v1/tasks/{$task->id}/reopen", ['reason' => 'New information'])->assertOk();
        $this->actingAs($leader)->postJson("/api/v1/tasks/{$task->id}/request-changes", ['comment' => ''])->assertUnprocessable();
        self::assertSame(TaskStatus::InProgress, $task->fresh()->status);
        self::assertNull($task->fresh()->approved_by);
        self::assertSame(3, Activity::where('task_id', $task->id)->count());
    }

    /** Verify hidden tasks use the not-found error envelope and leaders cannot self-approve. */
    public function test_review_hides_invisible_tasks_and_blocks_team_leader_self_approval(): void
    {
        [$task, $assignee, $leader] = $this->teamTask();
        $outsider = User::factory()->create(['role' => Role::Employee]);
        $this->actingAs($outsider)->postJson("/api/v1/tasks/{$task->id}/submit")
            ->assertNotFound()->assertJsonPath('code', 'not_found');

        $selfAssigned = Task::create(['title' => 'Leader task', 'creator_id' => $leader->id, 'assignee_id' => $leader->id, 'status' => TaskStatus::Review]);
        $this->actingAs($leader)->postJson("/api/v1/tasks/{$selfAssigned->id}/approve")
            ->assertForbidden()->assertJsonPath('code', 'forbidden');
    }

    /** Create a task assigned to an employee in a leader's department. */
    private function teamTask(): array
    {
        $leader = User::factory()->create(['role' => Role::TeamLeader]);
        $department = Department::create(['name' => 'Design', 'leader_id' => $leader->id]);
        $assignee = User::factory()->create(['role' => Role::Employee, 'department_id' => $department->id]);
        $creator = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Review work', 'creator_id' => $creator->id, 'assignee_id' => $assignee->id]);

        return [$task, $assignee, $leader];
    }
}
