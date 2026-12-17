<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Check task subtask and watcher endpoints from SRS and API > Task detail. */
class TaskSubtaskWatcherEndpointsTest extends TestCase
{
    use RefreshDatabase;

    /** Verify assignees can toggle subtasks and unauthorized users cannot. */
    public function test_assignee_can_add_toggle_and_delete_subtasks(): void
    {
        $creator = User::factory()->create(['role' => Role::Employee]);
        $assignee = User::factory()->create(['role' => Role::Employee]);
        $outsider = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Task', 'creator_id' => $creator->id, 'assignee_id' => $assignee->id]);
        $this->actingAs($outsider)->postJson("/api/v1/tasks/{$task->id}/subtasks", ['title' => 'Probe'])->assertNotFound();
        $subtaskId = $this->actingAs($assignee)->postJson("/api/v1/tasks/{$task->id}/subtasks", ['title' => 'Step'])
            ->assertCreated()->json('data.id');

        $this->actingAs($assignee)->patchJson("/api/v1/subtasks/{$subtaskId}", ['is_done' => true])
            ->assertOk()->assertJsonPath('data.is_done', true);
        $this->actingAs($outsider)->patchJson("/api/v1/subtasks/{$subtaskId}", ['is_done' => false])->assertNotFound();
        $this->actingAs($assignee)->deleteJson("/api/v1/subtasks/{$subtaskId}")->assertOk();
    }

    /** Verify creators can manage watchers and invalid watcher IDs fail validation. */
    public function test_creator_can_add_and_remove_watchers(): void
    {
        $creator = User::factory()->create(['role' => Role::Employee]);
        $assignee = User::factory()->create(['role' => Role::Employee]);
        $watcher = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Task', 'creator_id' => $creator->id, 'assignee_id' => $assignee->id]);

        $this->actingAs($watcher)->postJson("/api/v1/tasks/{$task->id}/watchers", ['user_id' => $creator->id])->assertNotFound();
        $this->actingAs($creator)->postJson("/api/v1/tasks/{$task->id}/watchers", ['user_id' => 99999])
            ->assertUnprocessable();
        $this->actingAs($creator)->postJson("/api/v1/tasks/{$task->id}/watchers", ['user_id' => $watcher->id])->assertOk();
        self::assertTrue($task->watchers()->whereKey($watcher->id)->exists());
        $this->actingAs($creator)->deleteJson("/api/v1/tasks/{$task->id}/watchers/{$watcher->id}")->assertOk();
        self::assertFalse($task->watchers()->whereKey($watcher->id)->exists());
    }
}
