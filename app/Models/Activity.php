<?php

namespace App\Models;

use App\Enums\ActivityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Records append-only task history from Database > Schema: content around a task.
 */
class Activity extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['task_id', 'user_id', 'type', 'data'];

    protected function casts(): array
    {
        return ['type' => ActivityType::class, 'data' => 'array'];
    }

    /** Return the task this history entry belongs to. */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** Return the actor, when a user caused this event. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Prevent changes because activity history is append-only. */
    protected static function booted(): void
    {
        static::updating(fn (): bool => false);
        static::deleting(fn (): bool => false);
    }
}
