<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comments\StoreCommentRequest;
use App\Http\Requests\Comments\UpdateCommentRequest;
use App\Models\Activity;
use App\Models\Comment;
use App\Models\Task;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Handle task comments and the combined task feed from SRS and API > Task detail. */
class CommentController extends Controller
{
    use ApiResponse;

    /** Return task comments and activity events newest-first to visible task viewers. */
    public function feed(Request $request, Task $task): JsonResponse
    {
        Gate::authorize('view', $task);

        $comments = Comment::query()->where('task_id', $task->id)->with('user:id,name')->get()
            ->map(fn (Comment $comment): array => [
                'kind' => 'comment', 'id' => $comment->id,
                'user' => ['id' => $comment->user->id, 'name' => $comment->user->name],
                'body' => $comment->body, 'created_at' => $comment->created_at,
            ]);
        $events = Activity::query()->where('task_id', $task->id)->with('user:id,name')->get()
            ->map(fn (Activity $activity): array => [
                'kind' => 'event', 'type' => $activity->type?->value,
                'user' => $activity->user ? ['id' => $activity->user->id, 'name' => $activity->user->name] : null,
                'data' => $activity->data, 'created_at' => $activity->created_at,
            ]);

        return $this->success($comments->concat($events)->sortByDesc('created_at')->values());
    }

    /** Create a comment as the authenticated visible task viewer. */
    public function store(StoreCommentRequest $request, Task $task): JsonResponse
    {
        $comment = $task->comments()->create(['user_id' => $request->user()->id, 'body' => $request->validated('body')]);

        return $this->created($comment->load('user:id,name'));
    }

    /** Update an authored comment through its Form Request authorization. */
    public function update(UpdateCommentRequest $request, Comment $comment): JsonResponse
    {
        $comment->update($request->validated());

        return $this->success($comment->refresh()->load('user:id,name'));
    }

    /** Soft-delete an authored comment through CommentPolicy. */
    public function destroy(Request $request, Comment $comment): JsonResponse
    {
        Gate::authorize('delete', $comment);
        $comment->delete();

        return $this->success(null, 'Comment deleted.');
    }
}
