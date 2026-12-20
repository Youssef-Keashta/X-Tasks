<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Enforces task visibility and actions from SRS and API > Roles and permissions.
 */
class TaskPolicy
{
    /** Determine whether a user may create a single task. */
    public function create(User $user): bool
    {
        return $this->has($user, Permission::TasksCreate);
    }

    /** Determine whether a user may view a task without exposing its existence. */
    public function view(User $user, Task $task): Response
    {
        $visible = $this->has($user, Permission::TasksUpdateAll)
            || $task->creator_id === $user->id
            || $task->assignee_id === $user->id
            || $this->leadsTaskTeam($user, $task)
            || ($task->relationLoaded('watchers')
                ? $task->watchers->contains('id', $user->id)
                : $task->watchers()->whereKey($user->id)->exists());

        return $visible ? Response::allow() : Response::denyAsNotFound();
    }

    /** Determine whether a user may edit task details. */
    public function update(User $user, Task $task): bool
    {
        return $this->view($user, $task)->allowed() && (($this->has($user, Permission::TasksUpdateOwn) && $task->creator_id === $user->id)
            || ($this->has($user, Permission::TasksUpdateTeam) && $this->leadsTaskTeam($user, $task))
            || $this->has($user, Permission::TasksUpdateAll));
    }

    /** Determine whether a user may change task status or subtasks. */
    public function changeStatus(User $user, Task $task): bool
    {
        return ($this->has($user, Permission::TasksUpdateOwn) && $task->assignee_id === $user->id)
            || ($this->has($user, Permission::TasksUpdateTeam) && $this->leadsTaskTeam($user, $task))
            || $this->has($user, Permission::TasksUpdateAll);
    }

    /** Determine whether a user may approve work in Review. */
    public function approve(User $user, Task $task): bool
    {
        return $this->has($user, Permission::TasksApprove)
            && ($this->has($user, Permission::TasksUpdateAll)
                || ($this->leadsTaskTeam($user, $task) && $task->assignee_id !== $user->id));
    }

    /** Determine whether a user may reopen completed work. */
    public function reopen(User $user, Task $task): bool
    {
        return $this->has($user, Permission::TasksReopen)
            && ($this->has($user, Permission::TasksUpdateAll) || $this->leadsTaskTeam($user, $task));
    }

    /** Determine whether a user may manage other task watchers. */
    public function manageWatchers(User $user, Task $task): bool
    {
        return $this->view($user, $task)->allowed()
            && ($task->creator_id === $user->id
                || ($this->has($user, Permission::TasksUpdateTeam) && $this->leadsTaskTeam($user, $task))
                || $this->has($user, Permission::TasksUpdateAll));
    }

    /** Check whether the user's role grants a permission key. */
    private function has(User $user, Permission $permission): bool
    {
        return in_array($permission, $user->role->permissions(), true);
    }

    /** Check team scope through the department leader relationship. */
    private function leadsTaskTeam(User $user, Task $task): bool
    {
        return $task->assignee?->department?->leader_id === $user->id;
    }
}
