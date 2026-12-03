<?php

namespace App\Models;

use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskRun extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'trigger' => RunTrigger::class,
            'exit_code' => 'integer',
            'duration_ms' => 'integer',
            'output_truncated' => 'boolean',
            'occurred_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(TaskState::class, 'task_key', 'task_key');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rerunOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rerun_of_id');
    }

    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function scopeFinished(Builder $query): Builder
    {
        return $query->whereIn('status', [RunStatus::Success->value, RunStatus::Failed->value]);
    }

    public function durationLabel(): string
    {
        return $this->duration_ms === null ? '-' : Format::duration($this->duration_ms);
    }
}
