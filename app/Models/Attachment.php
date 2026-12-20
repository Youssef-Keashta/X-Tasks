<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Represents a private task file from Database > Schema: content around a task. */
class Attachment extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['task_id', 'stage_id', 'user_id', 'disk', 'path', 'file_name', 'mime', 'size'];

    /** Return the task containing this file. */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** Return the user who uploaded this file. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
