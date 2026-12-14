<?php

namespace App\Enums;

/**
 * Defines in-app notification types from SRS and API > Notification events.
 */
enum NotificationType: string
{
    case TaskAssigned = 'task_assigned';
    case TaskComment = 'task_comment';
    case TaskStatusChanged = 'task_status_changed';
    case ReviewRequested = 'review_requested';
    case TaskApproved = 'task_approved';
    case ChangesRequested = 'changes_requested';
    case TaskReopened = 'task_reopened';
    case TaskDueSoon = 'task_due_soon';
    case TaskOverdue = 'task_overdue';
    case StageHeadsUp = 'stage_heads_up';
    case StageStarted = 'stage_started';
    case StageReopened = 'stage_reopened';
}
