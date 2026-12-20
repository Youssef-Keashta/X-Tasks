<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Cover private attachment uploads, downloads, deletion, and task visibility from SRS and API > Security. */
class AttachmentEndpointsTest extends TestCase
{
    use RefreshDatabase;

    /** Verify visible viewers can upload random-named files and receive SRS attachment metadata. */
    public function test_visible_task_viewer_can_upload_private_attachment(): void
    {
        Storage::fake('private');
        $creator = User::factory()->create(['role' => Role::Employee]);
        $uploader = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Task', 'creator_id' => $creator->id, 'assignee_id' => $uploader->id]);

        $response = $this->actingAs($uploader)->postJson("/api/v1/tasks/{$task->id}/attachments", [
            'file' => UploadedFile::fake()->create('brief.pdf', 100, 'application/pdf'),
        ])->assertCreated()->assertJsonPath('data.file_name', 'brief.pdf')
            ->assertJsonPath('data.added_by.id', $uploader->id);
        $response->assertJsonPath('data.download_url', '/api/v1/attachments/'.$response->json('data.id'));

        $attachment = Attachment::query()->findOrFail($response->json('data.id'));
        self::assertSame('private', $attachment->disk);
        self::assertMatchesRegularExpression('/^attachments\/'.$task->id.'\/[0-9a-f-]{36}\.pdf$/', $attachment->path);
        Storage::disk('private')->assertExists($attachment->path);
        self::assertDatabaseHas('activities', ['task_id' => $task->id, 'type' => 'attachment_added']);
    }

    /** Verify upload size and content type rules reject oversized and unsupported files. */
    public function test_upload_validation_rejects_oversized_and_disallowed_files(): void
    {
        Storage::fake('private');
        $user = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Task', 'creator_id' => $user->id, 'assignee_id' => $user->id]);

        $this->actingAs($user)->postJson("/api/v1/tasks/{$task->id}/attachments", [
            'file' => UploadedFile::fake()->create('large.pdf', 20481, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonPath('code', 'validation_failed');

        $this->postJson("/api/v1/tasks/{$task->id}/attachments", [
            'file' => UploadedFile::fake()->create('script.svg', 10, 'image/svg+xml'),
        ])->assertUnprocessable()->assertJsonPath('code', 'validation_failed');
    }

    /** Verify invisible users cannot upload or download a task attachment. */
    public function test_invisible_user_gets_not_found_for_upload_and_download(): void
    {
        Storage::fake('private');
        $owner = User::factory()->create(['role' => Role::Employee]);
        $stranger = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Private task', 'creator_id' => $owner->id, 'assignee_id' => $owner->id]);
        $attachment = Attachment::create([
            'task_id' => $task->id, 'user_id' => $owner->id, 'disk' => 'private',
            'path' => 'attachments/'.$task->id.'/file.pdf', 'file_name' => 'file.pdf',
            'mime' => 'application/pdf', 'size' => 10,
        ]);
        Storage::disk('private')->put($attachment->path, 'test');

        $this->actingAs($stranger)->postJson("/api/v1/tasks/{$task->id}/attachments", [
            'file' => UploadedFile::fake()->create('brief.pdf', 10, 'application/pdf'),
        ])->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->getJson("/api/v1/attachments/{$attachment->id}")->assertNotFound()->assertJsonPath('code', 'not_found');
    }

    /** Verify authorized viewers can download the original filename and detected content type. */
    public function test_task_viewer_can_download_attachment(): void
    {
        Storage::fake('private');
        $creator = User::factory()->create(['role' => Role::Employee]);
        $uploader = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Task', 'creator_id' => $creator->id, 'assignee_id' => $uploader->id]);
        $attachment = Attachment::create([
            'task_id' => $task->id, 'user_id' => $uploader->id, 'disk' => 'private',
            'path' => 'attachments/'.$task->id.'/'.fake()->uuid().'.pdf', 'file_name' => 'brief.pdf',
            'mime' => 'application/pdf', 'size' => 4,
        ]);
        Storage::disk('private')->put($attachment->path, 'test');

        $response = $this->actingAs($creator)->get("/api/v1/attachments/{$attachment->id}")
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        self::assertStringContainsString('brief.pdf', $response->headers->get('Content-Disposition'));
    }

    /** Verify uploader and task editor can delete while another viewer cannot. */
    public function test_attachment_deletion_allows_uploader_or_task_editor_only(): void
    {
        Storage::fake('private');
        $creator = User::factory()->create(['role' => Role::Employee]);
        $uploader = User::factory()->create(['role' => Role::Employee]);
        $watcher = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Task', 'creator_id' => $creator->id, 'assignee_id' => $uploader->id]);
        $task->watchers()->attach($watcher->id);
        $uploaderAttachment = $this->attachment($task, $uploader);
        $creatorAttachment = $this->attachment($task, $uploader);

        $this->actingAs($watcher)->deleteJson("/api/v1/attachments/{$uploaderAttachment->id}")
            ->assertForbidden()->assertJsonPath('code', 'forbidden');
        $this->actingAs($uploader)->deleteJson("/api/v1/attachments/{$uploaderAttachment->id}")->assertOk();
        self::assertDatabaseMissing('attachments', ['id' => $uploaderAttachment->id]);
        Storage::disk('private')->assertMissing($uploaderAttachment->path);

        $this->actingAs($creator)->deleteJson("/api/v1/attachments/{$creatorAttachment->id}")->assertOk();
    }

    /** Verify task detail exposes loaded attachment metadata and download routes. */
    public function test_task_detail_includes_attachment_resource(): void
    {
        Storage::fake('private');
        $user = User::factory()->create(['role' => Role::Employee]);
        $task = Task::create(['title' => 'Task', 'creator_id' => $user->id, 'assignee_id' => $user->id]);
        $attachment = $this->attachment($task, $user);

        $this->actingAs($user)->getJson("/api/v1/tasks/{$task->id}")->assertOk()
            ->assertJsonPath('data.attachments.0.id', $attachment->id)
            ->assertJsonPath('data.attachments.0.added_by.id', $user->id)
            ->assertJsonPath('data.attachments.0.download_url', "/api/v1/attachments/{$attachment->id}");
    }

    /** Create private attachment metadata and its fake-disk file for authorization tests. */
    private function attachment(Task $task, User $user): Attachment
    {
        $path = 'attachments/'.$task->id.'/'.fake()->uuid().'.pdf';
        Storage::disk('private')->put($path, 'test');

        return Attachment::create([
            'task_id' => $task->id, 'user_id' => $user->id, 'disk' => 'private',
            'path' => $path, 'file_name' => 'brief.pdf', 'mime' => 'application/pdf', 'size' => 4,
        ]);
    }
}
