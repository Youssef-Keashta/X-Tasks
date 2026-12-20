<?php

namespace Tests\Feature;

use App\Enums\ActivityType;
use App\Models\Activity;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Checks append-only task history from Database > Schema: content around a task.
 */
class ActivitySchemaTest extends TestCase
{
    use RefreshDatabase;

    /** Verify activity actor, action, metadata, and immutable history. */
    public function test_activity_records_actor_action_and_metadata_without_updates_or_deletes(): void
    {
        $actor = User::factory()->create();
        $task = Task::create(['title' => 'Prepare launch', 'creator_id' => $actor->id]);
        $activity = Activity::create([
            'task_id' => $task->id,
            'user_id' => $actor->id,
            'type' => ActivityType::Submitted,
            'data' => ['from' => 'in_progress', 'to' => 'review'],
        ]);

        self::assertTrue($activity->task->is($task));
        self::assertTrue($activity->user->is($actor));
        self::assertSame(ActivityType::Submitted, $activity->type);
        self::assertSame(['from' => 'in_progress', 'to' => 'review'], $activity->data);

        $activity->type = ActivityType::Approved;
        self::assertFalse($activity->save());
        self::assertFalse($activity->delete());
        self::assertDatabaseHas('activities', ['id' => $activity->id, 'type' => 'submitted']);
    }
}
