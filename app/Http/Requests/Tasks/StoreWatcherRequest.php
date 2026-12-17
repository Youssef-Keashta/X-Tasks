<?php

namespace App\Http\Requests\Tasks;

use Illuminate\Foundation\Http\FormRequest;

/** Validate watcher assignment per SRS and API > Task permissions. */
class StoreWatcherRequest extends FormRequest
{
    /** Require task visibility and watcher-management permission. */
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $this->user()->can('view', $task) && $this->user()->can('manageWatchers', $task);
    }

    /** Return the only accepted watcher field. */
    public function rules(): array
    {
        return ['user_id' => ['required', 'integer', 'exists:users,id']];
    }
}
