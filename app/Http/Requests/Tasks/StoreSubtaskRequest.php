<?php

namespace App\Http\Requests\Tasks;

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

    /** Return accepted subtask fields. */
    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:200']];
    }
}
