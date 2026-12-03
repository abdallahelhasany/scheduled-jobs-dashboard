<?php

namespace App\Services;

use App\Actions\SyncTaskStates;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Models\User;
use App\Support\TaskDefinition;
use Illuminate\Support\Facades\DB;

/**
 * The only writer of run records: creation, start and finish all go through here
 * so the task summary and the failure notification stay in step with the history.
 */
class RunRecorder
{
    public function __construct(
        private readonly SyncTaskStates $sync,
        private readonly TaskStateRefresher $refresher,
        private readonly FailureNotifier $notifier,
    ) {}

    public function queue(TaskDefinition $definition, RunTrigger $trigger, ?User $user = null, ?TaskRun $rerunOf = null, ?string $note = null): TaskRun
    {
        $this->sync->ensure($definition);

        return TaskRun::query()->create([
            'task_key' => $definition->key,
            'trigger' => $trigger,
            'status' => RunStatus::Queued,
            'occurred_at' => now(),
            'user_id' => $user?->id,
            'rerun_of_id' => $rerunOf?->id,
            'note' => $note,
        ]);
    }

    public function startScheduled(TaskDefinition $definition): TaskRun
    {
        $this->sync->ensure($definition);

        return TaskRun::query()->create([
            'task_key' => $definition->key,
            'trigger' => RunTrigger::Scheduled,
            'status' => RunStatus::Running,
            'occurred_at' => now(),
            'started_at' => now(),
        ]);
    }

    /**
     * Moves a queued run to running. Returns false when another worker already took it,
     * so a duplicate delivery of the job never executes the task twice.
     */
    public function claim(TaskRun $run): bool
    {
        $claimed = TaskRun::query()
            ->whereKey($run->id)
            ->where('status', RunStatus::Queued->value)
            ->update(['status' => RunStatus::Running->value, 'started_at' => now(), 'updated_at' => now()]);

        if ($claimed === 1) {
            $run->refresh();
        }

        return $claimed === 1;
    }

    public function finish(TaskRun $run, int $exitCode, string $output, int $durationMs): TaskRun
    {
        $finished = DB::transaction(function () use ($run, $exitCode, $output, $durationMs) {
            $current = TaskRun::query()->whereKey($run->id)->lockForUpdate()->firstOrFail();

            if ($current->status->isFinished()) {
                return null;
            }

            $limit = (int) config('jobs-dashboard.output_limit_bytes');
            $truncated = strlen($output) > $limit;

            $current->forceFill([
                'status' => $exitCode === 0 ? RunStatus::Success : RunStatus::Failed,
                'exit_code' => $exitCode,
                'output' => $truncated ? substr($output, 0, $limit) : $output,
                'output_truncated' => $truncated,
                'started_at' => $current->started_at ?? now(),
                'finished_at' => now(),
                'duration_ms' => max(0, $durationMs),
            ])->save();

            $state = $this->refresher->refresh($current->task_key);

            return [$current, $state];
        });

        if ($finished === null) {
            return $run->refresh();
        }

        [$current, $state] = $finished;
        $this->notifyIfNeeded($current, $state);

        return $current;
    }

    public function fail(TaskRun $run, string $reason, int $exitCode = 1): TaskRun
    {
        $current = TaskRun::query()->findOrFail($run->id);
        $durationMs = $current->started_at ? (int) max(0, $current->started_at->diffInMilliseconds(now(), true)) : 0;

        return $this->finish($current, $exitCode, trim($current->output."\n".$reason), $durationMs);
    }

    private function notifyIfNeeded(TaskRun $run, ?TaskState $state): void
    {
        if ($state === null || $run->status !== RunStatus::Failed) {
            return;
        }

        if ($state->failure_streak === max(1, (int) config('jobs-dashboard.notify.failure_threshold'))) {
            $this->notifier->failed($run, $state);
        }
    }
}
