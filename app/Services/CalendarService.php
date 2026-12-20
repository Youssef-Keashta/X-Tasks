<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;

/** Find the viewer's dated task schedule from SRS and API > 5 My week. */
class CalendarService
{
    /**
     * Return tasks assigned to the user that overlap an inclusive date range.
     *
     * @return list<array{id: int, title: string, priority: string|null, status: string|null, start_date: string|null, due_date: string|null}>
     */
    public function tasks(User $user, string $from, string $to): array
    {
        $fromDate = CarbonImmutable::createFromFormat('Y-m-d', $from)->toDateString();
        $toDate = CarbonImmutable::createFromFormat('Y-m-d', $to)->toDateString();

        return Task::query()->where('assignee_id', $user->id)
            ->where(function ($dates) use ($fromDate, $toDate): void {
                $dates->where(function ($bounded) use ($fromDate, $toDate): void {
                    $bounded->whereNotNull('start_date')->whereNotNull('due_date')
                        ->whereDate('start_date', '<=', $toDate)->whereDate('due_date', '>=', $fromDate);
                })->orWhere(function ($dueOnly) use ($fromDate, $toDate): void {
                    $dueOnly->whereNull('start_date')->whereNotNull('due_date')
                        ->whereDate('due_date', '>=', $fromDate)->whereDate('due_date', '<=', $toDate);
                })->orWhere(function ($startOnly) use ($fromDate, $toDate): void {
                    $startOnly->whereNotNull('start_date')->whereNull('due_date')
                        ->whereDate('start_date', '>=', $fromDate)->whereDate('start_date', '<=', $toDate);
                });
            })
            ->orderByRaw('COALESCE(start_date, due_date) ASC')->orderBy('id')
            ->get(['id', 'title', 'priority', 'status', 'start_date', 'due_date'])
            ->map(fn (Task $task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'priority' => $task->priority?->value,
                'status' => $task->status?->value,
                'start_date' => $task->start_date?->toDateString(),
                'due_date' => $task->due_date?->toDateString(),
            ])->all();
    }
}
