<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Represents a single or staged task from SRS and API > Single tasks.
 */
class Task extends Model
{
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'type', 'title', 'description', 'status', 'priority', 'start_date', 'due_date',
        'project_id', 'client_id', 'creator_id', 'assignee_id', 'needs_review',
        'heads_up_days', 'repeat_rule', 'submitted_at', 'approved_by', 'approved_at',
        'completed_at', 'reopened_count',
    ];

    /** Cast database values to task domain types; weight remains derived from priority. */
    protected function casts(): array
    {
        return [
            'type' => TaskType::class,
            'status' => TaskStatus::class,
            'priority' => Priority::class,
            'start_date' => 'date',
            'due_date' => 'date',
            'needs_review' => 'boolean',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** Return the project's optional client project. */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** Return the optional directly linked client. */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Return the user who created the task. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /** Return the single optional assignee. */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** Return the user who approved the task, if any. */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Return checklist items attached to the task. */
    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class);
    }

    /** Return comments attached to the task. */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** Return file attachments belonging to the task. */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    /** Load the relations and counts required by TaskResource detail responses. */
    public function loadDetail(): self
    {
        return $this->load(['project', 'client', 'assignee.department', 'creator', 'watchers', 'subtasks', 'attachments.user:id,name'])
            ->loadCount('subtasks')
            ->loadCount(['subtasks as done_subtasks_count' => fn ($subtasks) => $subtasks->where('is_done', true)]);
    }

    /** Return users watching this task. */
    public function watchers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_watchers')->withTimestamps();
    }
}
