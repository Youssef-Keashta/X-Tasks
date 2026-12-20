<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Cover My Day and My Week calculations from SRS and API > 3 My Day numbers and 5 My week. */
class HomeCalendarEndpointsTest extends TestCase
{
    use RefreshDatabase;

    /** Verify weekly counts include assigned non-personal work only within Sunday through Thursday. */
    public function test_home_returns_working_week_counts_and_empty_meetings(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-15 12:00:00'));
        $user = User::factory()->create(['name' => 'Rawan', 'role' => Role::Employee]);
        $other = User::factory()->create(['role' => Role::Employee]);
        $this->task($other, $user, 'Sunday done', TaskStatus::Done, null, '2026-11-15');
        $this->task($other, $user, 'Thursday open', TaskStatus::InProgress, null, '2026-11-19');
        $this->task($other, $user, 'Friday', TaskStatus::Todo, null, '2026-11-20');
        $this->task($other, $user, 'Overdue', TaskStatus::Todo, null, '2026-11-14');
        $this->task($user, $user, 'Personal', TaskStatus::Done, null, '2026-11-18');
        $this->task($other, $user, 'Undated', TaskStatus::Todo);
        $this->actingAs($user)->getJson('/api/v1/home')->assertOk()
            ->assertJsonPath('data.greeting_name', 'Rawan')
            ->assertJsonPath('data.week.label', 'W47')
            ->assertJsonPath('data.week.starts_on', '2026-11-15')
            ->assertJsonPath('data.week.ends_on', '2026-11-19')
            ->assertJsonPath('data.done_count', 1)
            ->assertJsonPath('data.total_count', 2)
            ->assertJsonPath('data.meetings', []);
    }

    /** Verify calendar range overlap, one-date tasks, personal tasks, and assigned-user scope. */
    public function test_calendar_returns_only_assigned_dated_tasks_overlapping_the_range(): void
    {
        $user = User::factory()->create(['role' => Role::Employee]);
        $other = User::factory()->create(['role' => Role::Employee]);
        $overlap = $this->task($other, $user, 'Overlap', TaskStatus::InProgress, '2026-11-14', '2026-11-16');
        $this->task($other, $user, 'After range', TaskStatus::Todo, '2026-11-20', '2026-11-22');
        $dueOnly = $this->task($other, $user, 'Due only', TaskStatus::Todo, null, '2026-11-17');
        $startOnly = $this->task($other, $user, 'Start only', TaskStatus::Todo, '2026-11-18');
        $personal = $this->task($user, $user, 'Personal', TaskStatus::Todo, '2026-11-19', '2026-11-19');
        $this->task($other, $user, 'No dates', TaskStatus::Todo);
        $this->task($user, $other, 'Assigned away', TaskStatus::Todo, '2026-11-16', '2026-11-18');

        $this->actingAs($user)->getJson('/api/v1/calendar?from=2026-11-16&to=2026-11-19')->assertOk()
            ->assertJsonPath('data.meetings', [])
            ->assertJsonPath('data.tasks.0.id', $overlap->id)
            ->assertJsonPath('data.tasks.1.id', $dueOnly->id)
            ->assertJsonPath('data.tasks.2.id', $startOnly->id)
            ->assertJsonPath('data.tasks.3.id', $personal->id)
            ->assertJsonCount(4, 'data.tasks');
    }

    /** Verify missing, malformed, and reversed calendar date ranges return validation errors. */
    public function test_calendar_rejects_invalid_date_ranges(): void
    {
        $user = User::factory()->create(['role' => Role::Employee]);

        $this->actingAs($user)->getJson('/api/v1/calendar')->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed');
        $this->getJson('/api/v1/calendar?from=2026-02-30&to=2026-03-01')->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed');
        $this->getJson('/api/v1/calendar?from=2026-11-20&to=2026-11-19')->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed');
    }

    /** Verify both home and calendar endpoints require authentication. */
    public function test_home_and_calendar_require_authentication(): void
    {
        $this->getJson('/api/v1/home')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
        $this->getJson('/api/v1/calendar?from=2026-11-15&to=2026-11-19')
            ->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
    }

    /** Create a task with specific ownership, status, and date bounds for calendar assertions. */
    private function task(
        User $creator,
        User $assignee,
        string $title,
        TaskStatus $status,
        ?string $startDate = null,
        ?string $dueDate = null,
    ): Task {
        return Task::create([
            'title' => $title,
            'creator_id' => $creator->id,
            'assignee_id' => $assignee->id,
            'status' => $status,
            'start_date' => $startDate,
            'due_date' => $dueDate,
        ]);
    }
}
