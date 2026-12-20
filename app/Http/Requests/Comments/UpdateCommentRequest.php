<?php

namespace App\Http\Requests\Comments;

use App\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Validate comment edits and enforce author-only changes for SRS and API > Task detail. */
class UpdateCommentRequest extends FormRequest
{
    /** Authorize edits through CommentPolicy while hiding invisible parent tasks. */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('comment'));
    }

    /** Return hidden-task 404s and visible non-author 403s. */
    protected function failedAuthorization(): void
    {
        /** @var Comment $comment */
        $comment = $this->route('comment');

        if ($comment->task && $this->user()->can('view', $comment->task)) {
            throw new AccessDeniedHttpException('This action is unauthorized.');
        }

        throw new NotFoundHttpException('Not found.');
    }

    /** Require a non-empty comment body within the agreed text limit. */
    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:5000']];
    }
}
