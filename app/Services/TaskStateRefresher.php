<?php

namespace App\Services;

use App\Enums\RunStatus;
use App\Models\TaskRun;
use App\Models\TaskState;

/**
 * Recomputes a task's summary from its run history. Deriving the streak from
 * history (not incrementing a counter) keeps it right when runs finish out of order.
 */
class TaskStateRefresher
{
    public function refresh(string $taskKey): ?TaskState
    {
        $state = TaskState::query()->where('task_key', $taskKey)->lockForUpdate()->first();

        if ($state === null) {
            return null;
        }

        $last = TaskRun::query()->where('task_key', $taskKey)->finished()->latestFirst()->first();

        $lastSuccess = TaskRun::query()
            ->where('task_key', $taskKey)
            ->where('status', RunStatus::Success->value)
            ->latestFirst()
            ->first();

        $failures = TaskRun::query()
            ->where('task_key', $taskKey)
            ->where('status', RunStatus::Failed->value);

        if ($lastSuccess !== null) {
            $failures->where(function ($query) use ($lastSuccess) {
                $query->where('occurred_at', '>', $lastSuccess->occurred_at)
                    ->orWhere(function ($same) use ($lastSuccess) {
                        $same->where('occurred_at', $lastSuccess->occurred_at)->where('id', '>', $lastSuccess->id);
                    });
            });
        }

        $lastFailed = TaskRun::query()
            ->where('task_key', $taskKey)
            ->where('status', RunStatus::Failed->value)
            ->latestFirst()
            ->first();

        $state->forceFill([
            'last_run_id' => $last?->id,
            'last_status' => $last?->status->value,
            'last_run_at' => $last?->started_at ?? $last?->occurred_at,
            'last_duration_ms' => $last?->duration_ms,
            'failure_streak' => $failures->count(),
            'last_failed_at' => $lastFailed?->finished_at ?? $lastFailed?->occurred_at,
        ])->save();

        return $state;
    }
}
