<?php

namespace Tests\Feature;

use App\Enums\ActivityType;
use App\Enums\Role;
use App\Models\Activity;
use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Cover comment CRUD, task feed, visibility, and detail loading from SRS and API > Task detail. */
class CommentEndpointsTest extends TestCase
{
    use RefreshDatabase;

    /** Verify visible users can post comments and authors can update and delete them. */
    public function test_comment_author_can_create_update_and_delete_comment(): void
    {
        $author = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Visible task', 'creator_id' => $author->id, 'assignee_id' => $author->id]);

        $created = $this->actingAs($author)->postJson("/api/v1/tasks/{$task->id}/comments", ['body' => 'Initial note'])
            ->assertCreated()->assertJsonPath('data.body', 'Initial note');
        $commentId = $created->json('data.id');

        $this->patchJson("/api/v1/comments/{$commentId}", ['body' => 'Edited note'])
            ->assertOk()->assertJsonPath('data.body', 'Edited note');
        $this->deleteJson("/api/v1/comments/{$commentId}")->assertOk();

        self::assertSoftDeleted('comments', ['id' => $commentId]);
    }

    /** Verify visible non-authors get 403 and users without task visibility get 404. */
    public function test_comment_edits_enforce_task_visibility_and_authorship(): void
    {
        $author = User::factory()->create(['role' => Role::Employee]);
        $viewer = User::factory()->create(['role' => Role::Employee]);
        $stranger = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Visible task', 'creator_id' => $author->id, 'assignee_id' => $viewer->id]);
        $comment = Comment::create(['task_id' => $task->id, 'user_id' => $author->id, 'body' => 'Note']);

        $this->actingAs($viewer)->patchJson("/api/v1/comments/{$comment->id}", ['body' => 'Changed'])
            ->assertForbidden()->assertJsonPath('code', 'forbidden');
        $this->actingAs($stranger)->patchJson("/api/v1/comments/{$comment->id}", ['body' => 'Changed'])
            ->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->actingAs($stranger)->postJson("/api/v1/tasks/{$task->id}/comments", ['body' => 'No'])
            ->assertNotFound()->assertJsonPath('code', 'not_found');
    }

    /** Verify comments and activity events share newest-first task feed ordering. */
    public function test_task_feed_merges_comments_and_events_newest_first(): void
    {
        $user = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Feed task', 'creator_id' => $user->id, 'assignee_id' => $user->id]);
        Activity::create(['task_id' => $task->id, 'user_id' => $user->id, 'type' => ActivityType::Submitted, 'data' => ['to' => 'review']]);
        $event = Activity::query()->where('task_id', $task->id)->first();
        DB::table('activities')->where('id', $event->id)->update(['created_at' => now()->subMinute()]);
        $comment = Comment::create(['task_id' => $task->id, 'user_id' => $user->id, 'body' => 'Newest']);
        $comment->forceFill(['created_at' => now()])->save();

        $this->actingAs($user)->getJson("/api/v1/tasks/{$task->id}/feed")->assertOk()
            ->assertJsonPath('data.0.kind', 'comment')->assertJsonPath('data.0.body', 'Newest')
            ->assertJsonPath('data.1.kind', 'event')->assertJsonPath('data.1.data.to', 'review');
    }

    /** Verify comment body validation and unauthenticated access use API errors. */
    public function test_comment_validation_and_authentication_are_enforced(): void
    {
        $user = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Task', 'creator_id' => $user->id, 'assignee_id' => $user->id]);

        $this->postJson("/api/v1/tasks/{$task->id}/comments", ['body' => 'Note'])
            ->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
        $this->actingAs($user)->postJson("/api/v1/tasks/{$task->id}/comments", ['body' => ''])
            ->assertUnprocessable()->assertJsonPath('code', 'validation_failed');
    }

    /** Verify task detail helper preserves loaded resources and subtask progress counts. */
    public function test_task_detail_endpoint_keeps_resource_relations_and_counts(): void
    {
        $user = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Task detail', 'creator_id' => $user->id, 'assignee_id' => $user->id]);
        $task->subtasks()->createMany([
            ['title' => 'Done item', 'is_done' => true],
            ['title' => 'Open item', 'is_done' => false],
        ]);

        $this->actingAs($user)->getJson("/api/v1/tasks/{$task->id}")->assertOk()
            ->assertJsonPath('data.subtasks.0.title', 'Done item')
            ->assertJsonPath('data.progress', 50);
    }
}
