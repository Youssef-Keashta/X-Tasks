<?php

namespace App\Services;

use App\Enums\ActivityType;
use App\Enums\TaskStatus;
use App\Models\Activity;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Apply task review transitions from SRS and API > API reference > 4 Review actions. */
class ReviewService
{
    /** Apply an allowed review action atomically and append its activity. */
    public function transition(Task $task, User $actor, string $action, ?string $note = null): bool
    {
        return DB::transaction(function () use ($task, $actor, $action, $note): bool {
            $task = Task::query()->lockForUpdate()->findOrFail($task->id);
            [$allowed, $target, $type] = match ($action) {
                'submit' => [[TaskStatus::Todo, TaskStatus::InProgress], TaskStatus::Review, ActivityType::Submitted],
                'approve' => [[TaskStatus::Review], TaskStatus::Done, ActivityType::Approved],
                'request-changes' => [[TaskStatus::Review], TaskStatus::InProgress, ActivityType::ChangesRequested],
                'reopen' => [[TaskStatus::Done], TaskStatus::InProgress, ActivityType::Reopened],
            };

            $lastAction = Activity::query()->where('task_id', $task->id)->latest('id')->value('type');
            $alreadyApplied = match ($action) {
                'submit' => $task->status === TaskStatus::Review && $lastAction === ActivityType::Submitted->value,
                'approve' => $task->status === TaskStatus::Done && $task->approved_by === $actor->id,
                'request-changes' => $task->status === TaskStatus::InProgress && $lastAction === ActivityType::ChangesRequested->value,
                'reopen' => $task->status === TaskStatus::InProgress && $lastAction === ActivityType::Reopened->value,
            };
            if ($alreadyApplied) {
                return false;
            }
            if (! in_array($task->status, $allowed, true)) {
                throw new \DomainException('invalid_transition');
            }

            $from = $task->status->value;
            $task->status = $target;
            if ($action === 'submit') {
                $task->submitted_at = now();
            } elseif ($action === 'approve') {
                $task->approved_by = $actor->id;
                $task->approved_at = now();
                $task->completed_at = now();
            } elseif ($action === 'reopen') {
                $task->reopened_count++;
                $task->completed_at = null;
            }
            $task->save();

            Activity::create([
                'task_id' => $task->id,
                'user_id' => $actor->id,
                'type' => $type,
                'data' => array_filter(['from' => $from, 'to' => $target->value, 'comment' => $action === 'request-changes' ? $note : null, 'reason' => $action === 'reopen' ? $note : null], fn ($value) => $value !== null),
            ]);

            return true;
        });
    }
}
