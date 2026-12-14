<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represents a department and its leader and members from Database > Schema: people.
 */
class Department extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'leader_id',
    ];

    /**
     * Return the department leader from Database > Schema: people.
     */
    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    /**
     * Return members assigned to this department from Database > Schema: people.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
