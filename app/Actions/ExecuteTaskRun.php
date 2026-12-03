<?php

namespace App\Actions;

use App\Models\TaskRun;
use App\Services\RunRecorder;
use App\Services\ScheduleInspector;
use App\Services\TaskExecutor;

/**
 * Worker side of a queued run: claim it, execute the task, write the result back.
 */
class ExecuteTaskRun
{
    public function __construct(
        private readonly ScheduleInspector $inspector,
        private readonly TaskExecutor $executor,
        private readonly RunRecorder $recorder,
    ) {}

    public function handle(int $runId): void
    {
        $run = TaskRun::query()->find($runId);

        if ($run === null || ! $this->recorder->claim($run)) {
            return;
        }

        $definition = $this->inspector->find($run->task_key);

        if ($definition === null) {
            $this->recorder->fail($run, 'The task is no longer in the schedule.', 127);

            return;
        }

        $result = $this->executor->execute($definition);

        $this->recorder->finish($run, $result->exitCode, $result->output, $result->durationMs);
    }
}
