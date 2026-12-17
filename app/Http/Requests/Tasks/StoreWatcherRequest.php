<?php

namespace App\Http\Requests\Tasks;

use Illuminate\Auth\Access\AuthorizationException;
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

    /** Hide invisible tasks and return forbidden for visible tasks without watcher rights. */
    protected function failedAuthorization(): void
    {
        $task = $this->route('task');

        throw (new AuthorizationException('This action is unauthorized.'))
            ->withStatus($this->user()->can('view', $task) ? 403 : 404);
    }

    /** Return the only accepted watcher field. */
    public function rules(): array
    {
        return ['user_id' => ['required', 'integer', 'exists:users,id']];
    }
}
