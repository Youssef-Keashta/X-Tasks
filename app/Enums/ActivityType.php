<?php

namespace App\Enums;

/**
 * Defines task activity event values from SRS and API > Enums.
 */
enum ActivityType: string
{
    case Created = 'created';
    case StatusChanged = 'status_changed';
    case AssigneeChanged = 'assignee_changed';
    case DatesChanged = 'dates_changed';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case ChangesRequested = 'changes_requested';
    case Reopened = 'reopened';
    case AttachmentAdded = 'attachment_added';
    case SubtaskAdded = 'subtask_added';
    case SubtaskDone = 'subtask_done';
    case StageStarted = 'stage_started';
    case StageDone = 'stage_done';
    case StageReopened = 'stage_reopened';
}
