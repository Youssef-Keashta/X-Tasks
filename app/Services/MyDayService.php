<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Support\WorkingWeek;

/** Calculate My Day's weekly completion numbers from SRS and API > 3 My Day numbers. */
class MyDayService
{
    /**
     * Return the viewer's current working-week counts and presentation fields.
     *
     * @return array{greeting_name: string, week: array{label: string, starts_on: string, ends_on: string}, done_count: int, total_count: int, meetings: array{}}
     */
    public function summary(User $user): array
    {
        $bounds = WorkingWeek::bounds();
        $tasks = Task::query()->where('assignee_id', $user->id)
            ->whereColumn('creator_id', '!=', 'assignee_id')
            ->whereDate('due_date', '>=', $bounds['start']->toDateString())
            ->whereDate('due_date', '<=', $bounds['end']->toDateString());

        return [
            'greeting_name' => $user->name,
            'week' => [
                'label' => WorkingWeek::label($bounds['start']),
                'starts_on' => $bounds['start']->toDateString(),
                'ends_on' => $bounds['end']->toDateString(),
            ],
            'done_count' => (clone $tasks)->where('status', TaskStatus::Done->value)->count(),
            'total_count' => $tasks->count(),
            'meetings' => [],
        ];
    }
}
