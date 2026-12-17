<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represents a client linked to projects and tasks from Database > Schema: tasks.
 */
class Client extends Model
{
    /** @var list<string> */
    protected $fillable = ['name'];

    /** Return projects owned by this client. */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /** Return tasks linked directly to this client. */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
