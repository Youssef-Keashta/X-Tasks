<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\Client;
use App\Models\Project;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Checks P2 task schema relationships and casts from Database > Schema: tasks.
 */
class TaskSchemaTest extends TestCase
{
    use RefreshDatabase;

    /** Verify task relations, defaults, and soft deletion. */
    public function test_task_schema_relations_casts_and_soft_deletes(): void
    {
        $client = Client::create(['name' => 'Acme']);
        $project = Project::create(['name' => 'Launch', 'client_id' => $client->id]);
        $creator = User::factory()->create();
        $assignee = User::factory()->create();
        $watcher = User::factory()->create();
        $task = Task::create([
            'title' => 'Prepare launch',
            'project_id' => $project->id,
            'client_id' => $client->id,
            'creator_id' => $creator->id,
            'assignee_id' => $assignee->id,
            'priority' => Priority::High,
            'start_date' => '2026-12-17',
            'due_date' => '2026-12-20',
        ]);
        $subtask = $task->subtasks()->create(['title' => 'Draft copy']);
        $task->watchers()->attach($watcher);
        $task->refresh();

        self::assertSame(TaskType::Single, $task->type);
        self::assertSame(TaskStatus::Todo, $task->status);
        self::assertSame(Priority::High, $task->priority);
        self::assertTrue($task->needs_review);
        self::assertSame('never', $task->repeat_rule);
        self::assertSame('2026-12-17', $task->start_date->toDateString());
        self::assertTrue($task->project->client->is($client));
        self::assertTrue($task->creator->is($creator));
        self::assertTrue($task->assignee->is($assignee));
        self::assertTrue($task->watchers->contains($watcher));
        self::assertTrue($subtask->task->is($task));

        $task->delete();

        self::assertNull(Task::find($task->id));
        self::assertNotNull(Task::withTrashed()->find($task->id));
        self::assertInstanceOf(Subtask::class, $task->subtasks()->first());
    }
}
