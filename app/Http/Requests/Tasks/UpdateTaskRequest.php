<?php

namespace App\Http\Requests\Tasks;

use App\Enums\Priority;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validate whitelisted task updates and optimistic concurrency per SRS security checklist. */
class UpdateTaskRequest extends FormRequest
{
    /** Authorize only visible tasks that the user may edit. */
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $this->user()->can('view', $task) && $this->user()->can('update', $task);
    }

    /** Hide tasks outside the user's visibility scope while preserving 403 for visible tasks. */
    protected function failedAuthorization(): void
    {
        $task = $this->route('task');

        throw (new AuthorizationException('This action is unauthorized.'))
            ->withStatus($this->user()->can('view', $task) ? 403 : 404);
    }

    /** Return accepted task update fields. */
    public function rules(): array
    {
        return [
            'updated_at' => ['required', 'date'],
            'title' => ['sometimes', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string'],
            'assignee_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'priority' => ['sometimes', Rule::enum(Priority::class)],
            'start_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'due_date' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'project_id' => ['sometimes', 'nullable', 'integer', 'exists:projects,id'],
            'client_id' => ['sometimes', 'nullable', 'integer', 'exists:clients,id'],
            'repeat' => ['sometimes', 'in:never,daily,weekly,biweekly,monthly'],
        ];
    }
}
