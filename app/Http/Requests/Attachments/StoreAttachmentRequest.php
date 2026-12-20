<?php

namespace App\Http\Requests\Attachments;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Validate private uploads and task visibility from SRS and API > Security. */
class StoreAttachmentRequest extends FormRequest
{
    /** Restrict uploads to visible tasks. */
    public function authorize(): bool
    {
        return $this->user()->can('view', $this->route('task'));
    }

    /** Hide task identifiers callers cannot view. */
    protected function failedAuthorization(): void
    {
        /** @var Task $task */
        $task = $this->route('task');

        if (! $this->user()->can('view', $task)) {
            throw new NotFoundHttpException('Not found.');
        }
    }

    /** Enforce the proposed 20 MB and approved file-type limits. */
    public function rules(): array
    {
        return [
            'file' => [
                'required', 'file', 'max:20480',
                'mimes:pdf,jpg,jpeg,png,gif,webp,doc,docx,xls,xlsx,ppt,pptx,zip',
                'mimetypes:application/pdf,image/jpeg,image/png,image/gif,image/webp,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation,application/zip,application/x-zip-compressed',
            ],
        ];
    }
}
