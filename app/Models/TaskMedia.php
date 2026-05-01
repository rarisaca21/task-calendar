<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskMedia extends Model
{
    protected $table = 'task_media';

    protected $fillable = [
        'task_id',
        'path',
        'media_type',
        'description',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
