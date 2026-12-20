<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Enforces comment authorship and task visibility from SRS and API > Roles and permissions. */
class CommentPolicy
{
    /** Determine whether the author may edit a visible task comment. */
    public function update(User $user, Comment $comment): Response
    {
        if (! $comment->task || ! $user->can('view', $comment->task)) {
            return Response::denyAsNotFound();
        }

        return $comment->user_id === $user->id ? Response::allow() : Response::deny();
    }

    /** Determine whether the author may delete a visible task comment. */
    public function delete(User $user, Comment $comment): Response
    {
        return $this->update($user, $comment);
    }
}
