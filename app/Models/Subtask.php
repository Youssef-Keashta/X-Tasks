<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Represents a checklist item attached to a task from Database > Schema: content around a task.
 */
class Subtask extends Model
{
    /** @var list<string> */
    protected $fillable = ['task_id', 'stage_id', 'title', 'is_done', 'position'];

    /** Cast the completion flag for task detail responses. */
    protected function casts(): array
    {
        return ['is_done' => 'boolean'];
    }

    /** Return the parent task. */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
