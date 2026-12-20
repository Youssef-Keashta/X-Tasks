<?php

namespace App\Http\Requests\Comments;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Validate comment creation and require task visibility from SRS and API > Task detail. */
class StoreCommentRequest extends FormRequest
{
    /** Allow only task viewers to create comments. */
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('task'));
    }

    /** Hide tasks the caller cannot view. */
    protected function failedAuthorization(): void
    {
        /** @var Task $task */
        $task = $this->route('task');

        if ($this->user()->can('view', $task)) {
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
