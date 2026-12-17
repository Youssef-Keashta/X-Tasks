<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represents a client project and its tasks from Database > Schema: tasks.
 */
class Project extends Model
{
    /** @var list<string> */
    protected $fillable = ['name', 'client_id'];

    /** Return the optional client for this project. */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Return tasks grouped under this project. */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
