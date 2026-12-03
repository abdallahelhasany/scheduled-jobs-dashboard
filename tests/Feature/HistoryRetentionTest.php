<?php

namespace Tests\Feature;

use App\Actions\PruneRunHistory;
use App\Actions\SyncTaskStates;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\MissedRun;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Services\TaskStateRefresher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsesTestSchedule;
use Tests\TestCase;

class HistoryRetentionTest extends TestCase
{
    use RefreshDatabase, UsesTestSchedule;

    private function state(): TaskState
    {
        $this->emptySchedule()->exec('true')->hourly()->name('Hourly');
        app(SyncTaskStates::class)->handle();

        return TaskState::query()->sole();
    }

    private function record(TaskState $state, string $at, RunStatus $status = RunStatus::Success): TaskRun
    {
        return TaskRun::query()->create([
            'task_key' => $state->task_key, 'trigger' => RunTrigger::Scheduled, 'status' => $status,
            'exit_code' => $status === RunStatus::Failed ? 1 : 0, 'occurred_at' => $at, 'started_at' => $at, 'finished_at' => $at, 'duration_ms' => 10,
        ]);
    }

    public function test_finished_runs_older_than_the_retention_window_are_deleted(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $state = $this->state();
        $old = $this->record($state, '2026-10-01 00:00:00');
        $recent = $this->record($state, '2026-12-01 00:00:00');
        MissedRun::query()->create(['task_key' => $state->task_key, 'due_at' => '2026-10-01 00:00:00', 'detected_at' => '2026-10-01 00:10:00']);

        $deleted = app(PruneRunHistory::class)->handle(30);

        $this->assertSame(1, $deleted);
        $this->assertNull($old->fresh());
        $this->assertNotNull($recent->fresh());
        $this->assertSame(0, MissedRun::query()->count());
    }

    public function test_unfinished_runs_are_never_pruned_by_age(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $state = $this->state();
        $running = TaskRun::query()->create([
            'task_key' => $state->task_key, 'trigger' => RunTrigger::Manual, 'status' => RunStatus::Running, 'occurred_at' => '2026-09-01 00:00:00',
        ]);

        app(PruneRunHistory::class)->handle(30);

        $this->assertNotNull($running->fresh());
    }

    public function test_each_task_keeps_only_its_newest_runs_up_to_the_cap(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        config(['jobs-dashboard.max_runs_per_task' => 3]);
        $state = $this->state();

        foreach (range(1, 6) as $hour) {
            $this->record($state, sprintf('2026-12-03 0%d:00:00', $hour));
        }

        app(PruneRunHistory::class)->handle(30);

        $kept = TaskRun::query()->orderBy('occurred_at')->pluck('occurred_at')->map->format('H:i')->all();
        $this->assertSame(['04:00', '05:00', '06:00'], $kept);
    }

    public function test_the_task_summary_is_recomputed_after_pruning(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $state = $this->state();
        $this->record($state, '2026-10-01 00:00:00', RunStatus::Failed);
        $this->record($state, '2026-10-02 00:00:00', RunStatus::Failed);
        app(TaskStateRefresher::class)->refresh($state->task_key);
        $this->assertSame(2, $state->fresh()->failure_streak);

        app(PruneRunHistory::class)->handle(30);

        $state->refresh();
        $this->assertSame(0, $state->failure_streak);
        $this->assertNull($state->last_status);
    }

    public function test_the_prune_command_reports_what_it_deleted(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $state = $this->state();
        $this->record($state, '2026-09-01 00:00:00');

        $this->artisan('jobs:prune-history', ['--days' => 7])->expectsOutput('Deleted 1 runs.')->assertSuccessful();
    }
}
