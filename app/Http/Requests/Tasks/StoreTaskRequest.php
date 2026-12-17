<?php

namespace App\Http\Requests\Tasks;

use App\Enums\Priority;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'due_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'project_id' => ['sometimes', 'nullable', 'integer', 'exists:projects,id'],
            'client_id' => ['sometimes', 'nullable', 'integer', 'exists:clients,id'],
            'repeat' => ['sometimes', 'in:never,daily,weekly,biweekly,monthly'],
            'watcher_ids' => ['sometimes', 'array'],
            'watcher_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }

    /** Require due dates to follow non-null start dates, including explicit null starts. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $startDate = $this->input('start_date');
            $dueDate = $this->input('due_date');

            if ($startDate && $dueDate && $dueDate < $startDate) {
                $validator->errors()->add('due_date', 'The due date must be on or after the start date.');
            }
        });
    }
}
