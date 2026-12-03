<?php

namespace App\Jobs;

use App\Actions\ExecuteTaskRun;
use App\Models\TaskRun;
use App\Services\RunRecorder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunScheduledTaskJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $runId)
    {
        $this->timeout = (int) config('jobs-dashboard.process_timeout') + 30;
    }

    public function handle(ExecuteTaskRun $action): void
    {
        $action->handle($this->runId);
    }

    public function failed(Throwable $exception): void
    {
        $run = TaskRun::query()->find($this->runId);

        if ($run !== null && ! $run->status->isFinished()) {
            app(RunRecorder::class)->fail($run, 'Worker error: '.$exception->getMessage());
        }
    }
}
