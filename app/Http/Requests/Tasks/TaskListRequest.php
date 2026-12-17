<?php

namespace App\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

/** Validate task list scope and pagination per SRS and API > Task list. */
class TaskListRequest extends FormRequest
{
    /** Allow authenticated task-list requests. */
    public function authorize(): bool
    {
        return true;
    }

    /** Return accepted task list query fields. */
    public function rules(): array
    {
        return [
            'scope' => ['required', 'in:mine,assigned,team,personal'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }
}
