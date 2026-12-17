<?php

namespace App\Http\Requests\Tasks;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

/** Validate checklist completion changes per SRS and API > Task detail. */
class UpdateSubtaskRequest extends FormRequest
{
    /** Authorize the parent task's assignee or permitted team editor. */
    public function authorize(): bool
    {
        $subtask = $this->route('subtask');

        return $this->user()->can('view', $subtask->task) && $this->user()->can('changeStatus', $subtask->task);
    }

    /** Hide invisible parent tasks and retain forbidden status for visible tasks. */
    protected function failedAuthorization(): void
    {
        $task = $this->route('subtask')->task;

        throw (new AuthorizationException('This action is unauthorized.'))
            ->withStatus($this->user()->can('view', $task) ? 403 : 404);
    }

    /** Return accepted toggle fields. */
    public function rules(): array
    {
        return ['is_done' => ['required', 'boolean']];
    }
}
