<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ActivityType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attachments\StoreAttachmentRequest;
use App\Http\Resources\AttachmentResource;
use App\Models\Activity;
use App\Models\Attachment;
use App\Models\Task;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/** Handle private task file uploads and downloads from SRS and API > Task detail. */
class AttachmentController extends Controller
{
    use ApiResponse;

    /** Store a validated random-named file and record its activity transactionally. */
    public function store(StoreAttachmentRequest $request, Task $task): JsonResponse
    {
        $file = $request->file('file');
        $path = 'attachments/'.$task->id.'/'.Str::uuid().'.'.$file->extension();
        $storedPath = Storage::disk('private')->putFileAs(dirname($path), $file, basename($path));

        if ($storedPath === false) {
            throw new \RuntimeException('The private attachment could not be stored.');
        }

        try {
            $attachment = DB::transaction(function () use ($file, $request, $task, $storedPath): Attachment {
                $attachment = Attachment::create([
                    'task_id' => $task->id,
                    'user_id' => $request->user()->id,
                    'disk' => 'private',
                    'path' => $storedPath,
                    'file_name' => $file->getClientOriginalName(),
                    'mime' => $file->getMimeType() ?: 'application/octet-stream',
                    'size' => $file->getSize(),
                ]);

                Activity::create([
                    'task_id' => $task->id,
                    'user_id' => $request->user()->id,
                    'type' => ActivityType::AttachmentAdded,
                    'data' => ['attachment_id' => $attachment->id, 'file_name' => $attachment->file_name],
                ]);

                return $attachment;
            });
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($storedPath);
            throw $exception;
        }

        return $this->created(AttachmentResource::make($attachment->load('user:id,name'))->resolve($request));
    }

    /** Stream an attachment only after task visibility and disk existence checks. */
    public function show(Request $request, Attachment $attachment): StreamedResponse
    {
        if (! $request->user()->can('view', $attachment)) {
            throw new NotFoundHttpException('Not found.');
        }

        $disk = Storage::disk($attachment->disk);
        if (! $disk->exists($attachment->path)) {
            throw new NotFoundHttpException('Not found.');
        }

        return $disk->download($attachment->path, $attachment->file_name, ['Content-Type' => $attachment->mime]);
    }

    /** Delete an attachment and its private file for its uploader or task editor. */
    public function destroy(Request $request, Attachment $attachment): JsonResponse
    {
        if (! $request->user()->can('view', $attachment)) {
            throw new NotFoundHttpException('Not found.');
        }
        if (! $request->user()->can('delete', $attachment)) {
            throw new AccessDeniedHttpException('This action is unauthorized.');
        }

        $disk = Storage::disk($attachment->disk);
        if (! $disk->delete($attachment->path) && $disk->exists($attachment->path)) {
            throw new \RuntimeException('The private attachment could not be deleted.');
        }
        $attachment->delete();

        return $this->success(null, 'Attachment deleted.');
    }
}
