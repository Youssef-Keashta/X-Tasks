<?php

namespace App\Http\Resources;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes task detail and exposes policy decisions from SRS and API > Task detail.
 *
 * @mixin Task
 */
class TaskResource extends JsonResource
{
    /** Return task fields and permissions for the authenticated viewer. */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'type' => $this->type?->value,
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority?->value,
            'status' => $this->status?->value,
            'project' => $this->project ? ['id' => $this->project->id, 'name' => $this->project->name] : null,
            'client' => $this->client ? ['id' => $this->client->id, 'name' => $this->client->name] : null,
            'start_date' => $this->start_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'repeat' => $this->repeat_rule,
            'assignee' => $this->person($this->assignee),
            'creator' => $this->person($this->creator),
            'watchers' => $this->whenLoaded('watchers', fn () => $this->watchers->map(fn ($watcher) => $this->person($watcher))),
            'subtasks' => $this->whenLoaded('subtasks', fn () => SubtaskResource::collection($this->subtasks)),
            'submitted_at' => $this->submitted_at,
            'approved_by' => $this->approved_by,
            'permissions' => [
                'can_edit' => $user->can('update', $this->resource),
                'can_change_status' => $user->can('changeStatus', $this->resource),
                'can_submit' => $user->can('changeStatus', $this->resource),
                'can_approve' => $user->can('approve', $this->resource),
                'can_reopen' => $user->can('reopen', $this->resource),
                'can_comment' => $user->can('view', $this->resource),
            ],
        ];
    }

    /** Return the public identifier and name for a related person. */
    private function person(mixed $user): ?array
    {
        return $user ? ['id' => $user->id, 'name' => $user->name] : null;
    }
}
