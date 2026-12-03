<?php

namespace Tests\Feature;

use App\Actions\RecordMissedRuns;
use App\Actions\SyncTaskStates;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\MissedRun;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Models\User;
use App\Notifications\MissedRunNotification;
use App\Services\MissedRunDetector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\UsesTestSchedule;
use Tests\TestCase;

class MissedRunTest extends TestCase
{
    use RefreshDatabase, UsesTestSchedule;

    private function nightlyTask(): TaskState
    {
        $this->travelTo('2026-12-01 12:00:00');
        $this->emptySchedule()->exec('true')->dailyAt('03:00')->name('Nightly');
        app(SyncTaskStates::class)->handle();

        return TaskState::query()->sole();
    }

    private function scheduledRun(TaskState $state, string $at, RunTrigger $trigger = RunTrigger::Scheduled): void
    {
        TaskRun::query()->create([
            'task_key' => $state->task_key, 'trigger' => $trigger, 'status' => RunStatus::Success, 'exit_code' => 0,
            'occurred_at' => $at, 'started_at' => $at, 'finished_at' => $at, 'duration_ms' => 5,
        ]);
    }

    public function test_a_due_time_with_no_recorded_run_is_missed_once_the_grace_period_passes(): void
    {
        $state = $this->nightlyTask();
        $this->scheduledRun($state, '2026-12-02 03:00:02');

        $this->travelTo('2026-12-03 03:10:00');
        $missed = app(MissedRunDetector::class)->detect();

        $this->assertCount(1, $missed);
        $this->assertSame('Nightly', $missed->first()->name);
        $this->assertSame('2026-12-03 03:00:00', $missed->first()->dueAt->toDateTimeString());
    }

    public function test_nothing_is_missed_within_the_grace_period(): void
    {
        $this->nightlyTask();

        $this->travelTo('2026-12-03 03:01:00');

        $this->assertCount(0, app(MissedRunDetector::class)->detect());
    }

    public function test_a_scheduled_run_at_or_after_the_due_time_clears_it(): void
    {
        $state = $this->nightlyTask();
        $this->scheduledRun($state, '2026-12-03 03:00:01');

        $this->travelTo('2026-12-03 03:10:00');

        $this->assertCount(0, app(MissedRunDetector::class)->detect());
    }

    public function test_a_manual_run_does_not_hide_a_missed_scheduler_run(): void
    {
        $state = $this->nightlyTask();
        $this->scheduledRun($state, '2026-12-03 03:05:00', RunTrigger::Manual);

        $this->travelTo('2026-12-03 03:10:00');

        $this->assertCount(1, app(MissedRunDetector::class)->detect());
    }

    public function test_a_task_first_seen_after_its_due_time_is_not_flagged(): void
    {
        $this->travelTo('2026-12-03 03:05:00');
        $this->emptySchedule()->exec('true')->dailyAt('03:00')->name('New task');
        app(SyncTaskStates::class)->handle();

        $this->travelTo('2026-12-03 03:20:00');

        $this->assertCount(0, app(MissedRunDetector::class)->detect());
    }

    public function test_the_watch_command_records_each_missed_slot_once_and_notifies_once(): void
    {
        Notification::fake();
        $this->nightlyTask();
        $this->travelTo('2026-12-03 03:10:00');

        Artisan::call('jobs:watch');
        Artisan::call('jobs:watch');
        $this->travelTo('2026-12-03 03:20:00');
        Artisan::call('jobs:watch');

        $this->assertSame(1, MissedRun::query()->count());
        Notification::assertSentOnDemandTimes(MissedRunNotification::class, 1);
    }

    public function test_the_next_missed_slot_is_a_new_record(): void
    {
        $this->nightlyTask();
        $this->travelTo('2026-12-03 03:10:00');
        $this->assertCount(1, app(RecordMissedRuns::class)->handle());

        $this->travelTo('2026-12-04 03:10:00');
        $this->assertCount(1, app(RecordMissedRuns::class)->handle());

        $this->assertSame(2, MissedRun::query()->count());
    }

    public function test_the_dashboard_flags_a_missed_task_clearly(): void
    {
        $this->nightlyTask();
        $this->travelTo('2026-12-03 03:10:00');

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('no scheduled run recorded')
            ->assertSee('Nightly');
    }

    public function test_the_dashboard_does_not_flag_a_task_that_ran(): void
    {
        $state = $this->nightlyTask();
        $this->scheduledRun($state, '2026-12-03 03:00:03');
        $this->travelTo('2026-12-03 03:10:00');

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('no scheduled run recorded');
    }

    public function test_stale_runs_are_closed_as_failed(): void
    {
        $state = $this->nightlyTask();
        $this->travelTo('2026-12-03 10:00:00');
        $stale = TaskRun::query()->create([
            'task_key' => $state->task_key, 'trigger' => RunTrigger::Manual, 'status' => RunStatus::Queued, 'occurred_at' => '2026-12-03 09:00:00',
        ]);
        $fresh = TaskRun::query()->create([
            'task_key' => $state->task_key, 'trigger' => RunTrigger::Manual, 'status' => RunStatus::Running, 'occurred_at' => '2026-12-03 09:59:00', 'started_at' => '2026-12-03 09:59:00',
        ]);

        Artisan::call('jobs:watch');

        $this->assertSame(RunStatus::Failed, $stale->fresh()->status);
        $this->assertSame(137, $stale->fresh()->exit_code);
        $this->assertSame(RunStatus::Running, $fresh->fresh()->status);
    }
}
