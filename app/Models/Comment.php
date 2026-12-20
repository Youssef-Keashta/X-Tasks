<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Represents an editable task comment from Database > Schema: content around a task. */
class Comment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['task_id', 'user_id', 'body'];

    /** Return the task containing this comment. */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** Return the author retained with this comment. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
