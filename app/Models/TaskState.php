<?php

namespace App\Models;

use App\Enums\RunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cached summary of one scheduled task. The schedule itself stays the source of
 * truth for what exists; this row carries what the history says about it.
 */
class TaskState extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'first_seen_at' => 'datetime',
            'last_run_at' => 'datetime',
            'last_failed_at' => 'datetime',
            'last_duration_ms' => 'integer',
            'failure_streak' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'task_key';
    }

    public function runs(): HasMany
    {
        return $this->hasMany(TaskRun::class, 'task_key', 'task_key');
    }

    public function lastStatus(): ?RunStatus
    {
        return $this->last_status ? RunStatus::from($this->last_status) : null;
    }
}
