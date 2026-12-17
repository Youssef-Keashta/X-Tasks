<?php

namespace App\Http\Requests\Tasks;

use App\Enums\Priority;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validate whitelisted task creation fields per SRS and API > Create a task. */
class StoreTaskRequest extends FormRequest
{
    /** Require the authenticated task creator. */
    public function authorize(): bool
    {
        return $this->user()->can('create', Task::class);
    }

    /** Return accepted task creation fields and constraints. */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string'],
            'assignee_id' => ['required', 'integer', 'exists:users,id'],
            'priority' => ['sometimes', Rule::enum(Priority::class)],
            'start_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'due_date' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'project_id' => ['sometimes', 'nullable', 'integer', 'exists:projects,id'],
            'client_id' => ['sometimes', 'nullable', 'integer', 'exists:clients,id'],
            'repeat' => ['sometimes', 'in:never,daily,weekly,biweekly,monthly'],
            'watcher_ids' => ['sometimes', 'array'],
            'watcher_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }
}
