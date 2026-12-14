<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes the current-user payload shared by login and `GET /me`.
 */
class UserResource extends JsonResource
{
    /**
     * Return the user fields defined by SRS and API > Login and `GET /me`.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $permissions = [];

        foreach ($this->role->permissions() as $permission) {
            $permissions[] = $permission->value;
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'job_title' => $this->job_title,
            'department' => $this->department
                ? ['id' => $this->department->id, 'name' => $this->department->name]
                : null,
            'photo_url' => null,
            'permissions' => $permissions,
        ];
    }
}
