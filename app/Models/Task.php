<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $fillable = [
        'project_id',
        'user_id',
        'title',
        'description',
        'type',
        'status',
        'start_at',
        'end_at',
        'is_recurring',
        'recurrence_type',
        'recurrence_interval',
        'recurrence_start_date',
        'assigned_user_id',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'is_recurring' => 'boolean',
        'recurrence_start_date' => 'date',
    ];
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(Subtask::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(TaskMedia::class);
    }
    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }
    public function comments()
    {
        return $this->hasMany(TaskComment::class);
    }
}
