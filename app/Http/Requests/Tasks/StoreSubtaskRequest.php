<?php

namespace App\Http\Requests\Tasks;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

/** Validate task checklist creation per SRS and API > Task detail. */
class StoreSubtaskRequest extends FormRequest
{
    /** Allow only users authorized to change task status and subtasks. */
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $this->user()->can('view', $task) && $this->user()->can('changeStatus', $task);
    }

    /** Hide invisible tasks and return forbidden for visible tasks without subtask rights. */
    protected function failedAuthorization(): void
    {
        $task = $this->route('task');

        throw (new AuthorizationException('This action is unauthorized.'))
            ->withStatus($this->user()->can('view', $task) ? 403 : 404);
    }

    /** Return accepted subtask fields. */
    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:200']];
    }
}
