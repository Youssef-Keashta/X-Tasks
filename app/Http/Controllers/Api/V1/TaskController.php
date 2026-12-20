<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\ReviewActionRequest;
use App\Http\Requests\Tasks\StoreSubtaskRequest;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\StoreWatcherRequest;
use App\Http\Requests\Tasks\TaskListRequest;
use App\Http\Requests\Tasks\UpdateSubtaskRequest;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Subtask;
use App\Models\Task;
use App\Services\ReviewService;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Handle task CRUD endpoints from SRS and API > API reference > Tasks. */
class TaskController extends Controller
{
    use ApiResponse;

    /** Submit a task for review. */
    public function submit(ReviewActionRequest $request, Task $task, ReviewService $service): JsonResponse
    {
        return $this->applyReview($request, $task, $service, 'submit');
    }

    /** Approve a task in review. */
    public function approve(ReviewActionRequest $request, Task $task, ReviewService $service): JsonResponse
    {
        return $this->applyReview($request, $task, $service, 'approve');
    }

    /** Request changes to a task in review. */
    public function requestChanges(ReviewActionRequest $request, Task $task, ReviewService $service): JsonResponse
    {
        return $this->applyReview($request, $task, $service, 'request-changes');
    }

    /** Reopen a completed task with a reason. */
    public function reopen(ReviewActionRequest $request, Task $task, ReviewService $service): JsonResponse
    {
        return $this->applyReview($request, $task, $service, 'reopen');
    }

    /** Run a transition and return the updated task resource. */
    private function applyReview(ReviewActionRequest $request, Task $task, ReviewService $service, string $action): JsonResponse
    {
        try {
            $service->transition($task, $request->user(), $action, $request->validated('comment') ?? $request->validated('reason'));
        } catch (\DomainException) {
            return $this->invalidTransition();
        }

        $task = $task->refresh()->load(['project', 'client', 'assignee.department', 'creator', 'watchers', 'subtasks'])
            ->loadCount('subtasks')->loadCount(['subtasks as done_subtasks_count' => fn ($subtasks) => $subtasks->where('is_done', true)]);

        return $this->success(TaskResource::make($task)->resolve($request));
    }

    /** List tasks in the requested user scope with paginated eager-loaded resources. */
    public function index(TaskListRequest $request): JsonResponse
    {
        $user = $request->user();
        $query = Task::query()->with(['project', 'client', 'assignee.department', 'creator', 'watchers:id'])
            ->withCount('subtasks')
            ->withCount(['subtasks as done_subtasks_count' => fn ($subtasks) => $subtasks->where('is_done', true)]);
        $query->where(function ($scope) use ($request, $user): void {
            match ($request->validated('scope')) {
                'mine' => $scope->where('assignee_id', $user->id)->whereColumn('creator_id', '!=', 'assignee_id'),
                'assigned' => $scope->where('creator_id', $user->id)->whereColumn('creator_id', '!=', 'assignee_id'),
                'personal' => $scope->where('creator_id', $user->id)->whereColumn('creator_id', 'assignee_id'),
                'team' => $scope->whereHas('assignee.department', fn ($department) => $department->where('leader_id', $user->id))
                    ->whereColumn('creator_id', '!=', 'assignee_id'),
            };
        });

        return $this->paginated($query->latest()->paginate(min((int) $request->input('per_page', 20), 50)), TaskResource::class);
    }

    /** Show a task only when policy grants visibility. */
    public function show(Task $task): JsonResponse
    {
        Gate::authorize('view', $task->load('watchers:id'));

        return $this->success(TaskResource::make($task->load(['project', 'client', 'assignee.department', 'creator', 'watchers', 'subtasks'])->loadCount('subtasks')->loadCount(['subtasks as done_subtasks_count' => fn ($subtasks) => $subtasks->where('is_done', true)]))->resolve(request()));
    }

    /** Create a task with authenticated creator and validated watchers. */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $data = $request->validated();
        $watcherIds = $data['watcher_ids'] ?? [];
        unset($data['watcher_ids']);
        $data['creator_id'] = $request->user()->id;
        $data['priority'] ??= 'medium';
        $data['repeat_rule'] = $data['repeat'] ?? 'never';
        unset($data['repeat']);

        $task = Task::create($data);
        $task->watchers()->sync($watcherIds);

        return $this->created(TaskResource::make($task->load(['project', 'client', 'assignee.department', 'creator', 'watchers', 'subtasks'])->loadCount('subtasks')->loadCount(['subtasks as done_subtasks_count' => fn ($subtasks) => $subtasks->where('is_done', true)]))->resolve($request));
    }

    /** Update an authorized task only when its loaded timestamp still matches. */
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        if (! $task->updated_at?->equalTo(Carbon::parse($request->validated('updated_at')))) {
            return $this->error('invalid_transition', 'The task changed since it was loaded.', 409);
        }

        $data = $request->safe()->except('updated_at');
        if (array_key_exists('repeat', $data)) {
            $data['repeat_rule'] = $data['repeat'];
            unset($data['repeat']);
        }
        $task->update($data);

        return $this->success(TaskResource::make($task->refresh()->load(['project', 'client', 'assignee.department', 'creator', 'watchers', 'subtasks'])->loadCount('subtasks')->loadCount(['subtasks as done_subtasks_count' => fn ($subtasks) => $subtasks->where('is_done', true)]))->resolve($request));
    }

    /** Soft-delete a visible task the user may edit. */
    public function destroy(Task $task): JsonResponse
    {
        Gate::authorize('view', $task);
        Gate::authorize('update', $task);
        $task->delete();

        return $this->success(null, 'Task deleted.');
    }

    /** Add a checklist item to a task. */
    public function storeSubtask(StoreSubtaskRequest $request, Task $task): JsonResponse
    {
        $subtask = $task->subtasks()->create(['title' => $request->validated('title')]);

        return $this->created(['id' => $subtask->id, 'title' => $subtask->title, 'is_done' => $subtask->is_done]);
    }

    /** Toggle a checklist item's completion without changing task status. */
    public function updateSubtask(UpdateSubtaskRequest $request, Subtask $subtask): JsonResponse
    {
        $subtask->update($request->validated());

        return $this->success(['id' => $subtask->id, 'title' => $subtask->title, 'is_done' => $subtask->is_done]);
    }

    /** Delete a checklist item from a task the user may change. */
    public function destroySubtask(Request $request, Subtask $subtask): JsonResponse
    {
        abort_unless($request->user()->can('view', $subtask->task), 404);
        Gate::authorize('changeStatus', $subtask->task);
        $subtask->delete();

        return $this->success(null, 'Subtask deleted.');
    }

    /** Add a user as a task watcher when the caller manages task watchers. */
    public function storeWatcher(StoreWatcherRequest $request, Task $task): JsonResponse
    {
        $task->watchers()->syncWithoutDetaching([$request->validated('user_id')]);

        return $this->success(null, 'Watcher added.');
    }

    /** Remove a user from a task's watcher list. */
    public function destroyWatcher(Request $request, Task $task, int $userId): JsonResponse
    {
        abort_unless($request->user()->can('view', $task), 404);
        Gate::authorize('manageWatchers', $task);
        $task->watchers()->detach($userId);

        return $this->success(null, 'Watcher removed.');
    }
}
