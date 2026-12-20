<?php

namespace App\Http\Resources;

use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Shapes task file metadata without exposing private storage paths. @mixin Attachment */
class AttachmentResource extends JsonResource
{
    /** Return the public file fields described by SRS and API > Task detail. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'file_name' => $this->file_name,
            'size' => $this->size,
            'added_by' => $this->whenLoaded('user', fn () => ['id' => $this->user->id, 'name' => $this->user->name]),
            'download_url' => "/api/v1/attachments/{$this->id}",
        ];
    }
}
