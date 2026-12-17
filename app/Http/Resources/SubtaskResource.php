<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes checklist items for SRS and API > Task detail.
 */
class SubtaskResource extends JsonResource
{
    /** Return the public subtask fields. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'is_done' => $this->is_done,
        ];
    }
}
