<?php

namespace App\Actions;

use App\Enums\RunTrigger;
use App\Exceptions\TaskNotScheduledException;
use App\Jobs\RunScheduledTaskJob;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Models\User;
use App\Services\RunRecorder;
use App\Services\ScheduleInspector;
use Illuminate\Support\Facades\DB;

/**
 * "Run now" and "re-run": records a queued run and dispatches the job. The
 * request returns straight away; the worker fills the record in when it finishes.
 */
class QueueTaskRun
{
    public function __construct(
        private readonly ScheduleInspector $inspector,
        private readonly RunRecorder $recorder,
    ) {}

    public function handle(TaskState $state, User $user, ?TaskRun $rerunOf = null, ?string $note = null): TaskRun
    {
        $definition = $this->inspector->find($state->task_key);

        if ($definition === null) {
            throw TaskNotScheduledException::forName($state->name);
        }

        return DB::transaction(function () use ($definition, $user, $rerunOf, $note) {
            $run = $this->recorder->queue(
                $definition,
                $rerunOf ? RunTrigger::Rerun : RunTrigger::Manual,
                $user,
                $rerunOf,
                $note,
            );

            RunScheduledTaskJob::dispatch($run->id)->afterCommit();

            return $run;
        });
    }
}
