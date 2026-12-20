<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Enforces attachment access through parent task visibility and edit permissions. */
class AttachmentPolicy
{
    /** Allow downloads only to viewers of the parent task. */
    public function view(User $user, Attachment $attachment): Response
    {
        if (! $attachment->task || ! $user->can('view', $attachment->task)) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    /** Allow deletion by the uploader or anyone who can edit the parent task. */
    public function delete(User $user, Attachment $attachment): Response
    {
        if (! $attachment->task || ! $user->can('view', $attachment->task)) {
            return Response::denyAsNotFound();
        }

        return $attachment->user_id === $user->id || $user->can('update', $attachment->task)
            ? Response::allow()
            : Response::deny();
    }
}
