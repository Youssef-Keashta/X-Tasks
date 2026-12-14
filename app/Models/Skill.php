<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Represents a reference skill without timestamps, as defined by Database > Schema: people.
 */
class Skill extends Model
{
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * Return users linked to this skill through the `skill_user` pivot.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
