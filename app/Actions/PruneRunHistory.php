<?php

namespace App\Actions;

use App\Models\MissedRun;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Services\TaskStateRefresher;
use Illuminate\Support\Facades\DB;

/**
 * History retention: finished runs older than the retention window go, and each
 * task keeps at most max_runs_per_task of its newest runs. Queued and running
 * runs are never touched here.
 */
class PruneRunHistory
{
    public function __construct(private readonly TaskStateRefresher $refresher) {}

    public function handle(?int $days = null): int
    {
        $days ??= (int) config('jobs-dashboard.retention_days');
        $max = (int) config('jobs-dashboard.max_runs_per_task');
        $cutoff = now()->subDays($days);

        $deleted = TaskRun::query()->finished()->where('occurred_at', '<', $cutoff)->delete();

        foreach (TaskRun::query()->select('task_key')->distinct()->pluck('task_key') as $key) {
            $keep = TaskRun::query()->where('task_key', $key)->latestFirst()->limit($max)->pluck('id');

            if ($keep->count() < $max) {
                continue;
            }

            $deleted += TaskRun::query()
                ->where('task_key', $key)
                ->finished()
                ->whereNotIn('id', $keep->all())
                ->delete();
        }

        MissedRun::query()->where('due_at', '<', $cutoff)->delete();

        DB::transaction(function () {
            TaskState::query()->pluck('task_key')->each(fn (string $key) => $this->refresher->refresh($key));
        });

        return $deleted;
    }
}
