<?php

namespace App\Actions;

use App\Enums\RunStatus;
use App\Models\TaskRun;
use App\Services\RunRecorder;

/**
 * Runs stuck in queued or running (a worker died, the queue was flushed) would
 * otherwise show as running forever. They are closed as failed.
 */
class ReapStaleRuns
{
    public function __construct(private readonly RunRecorder $recorder) {}

    public function handle(): int
    {
        $cutoff = now()->subSeconds((int) config('jobs-dashboard.stale_after_seconds'));
        $count = 0;

        TaskRun::query()
            ->whereIn('status', [RunStatus::Queued->value, RunStatus::Running->value])
            ->where('occurred_at', '<', $cutoff)
            ->orderBy('id')
            ->each(function (TaskRun $run) use (&$count) {
                $this->recorder->fail($run, 'Marked failed: the run never finished (worker stopped or queue lost the job).', 137);
                $count++;
            });

        return $count;
    }
}
