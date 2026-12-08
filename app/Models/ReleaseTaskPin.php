<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReleaseTaskPin extends Model
{
    protected $fillable = [
        'user_id',
        'release_task_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function releaseTask(): BelongsTo
    {
        return $this->belongsTo(ReleaseTask::class);
    }
}
