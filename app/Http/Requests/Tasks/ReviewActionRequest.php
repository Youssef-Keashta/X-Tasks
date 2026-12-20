<?php

namespace App\Http\Requests\Tasks;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

/** Validate review notes and policy access from SRS and API > API reference > 4 Review actions. */
class ReviewActionRequest extends FormRequest
{
    /** Authorize the selected review action while hiding invisible tasks. */
    public function authorize(): bool
    {
        $task = $this->route('task');
        $action = $this->route()->getActionMethod();
        $ability = in_array($action, ['approve', 'requestChanges'], true) ? 'approve' : ($action === 'reopen' ? 'reopen' : 'changeStatus');

        return $this->user()->can('view', $task) && $this->user()->can($ability, $task);
    }

    /** Return note rules for actions that require user-provided context. */
    public function rules(): array
    {
        $field = match ($this->route()->getActionMethod()) {
            'requestChanges' => 'comment',
            'reopen' => 'reason',
            default => null,
        };

        return $field ? [$field => ['required', 'string', 'max:5000']] : [];
    }

    /** Hide invisible tasks and forbid visible tasks without action rights. */
    protected function failedAuthorization(): void
    {
        $task = $this->route('task');

        throw (new AuthorizationException('This action is unauthorized.'))
            ->withStatus($this->user()->can('view', $task) ? 403 : 404);
    }
}
