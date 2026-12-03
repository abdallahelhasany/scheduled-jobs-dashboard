<?php

namespace Tests\Feature;

use App\Actions\SyncTaskStates;
use App\Models\TaskState;
use App\Services\ScheduleInspector;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsesTestSchedule;
use Tests\TestCase;

class ScheduleInspectorTest extends TestCase
{
    use RefreshDatabase, UsesTestSchedule;

    public function test_the_application_schedule_is_visible_outside_the_console(): void
    {
        $names = app(ScheduleInspector::class)->all()->pluck('name');

        $this->assertTrue($names->contains('Watch for missed runs'));
        $this->assertTrue($names->contains('Warm cache'));
        $this->assertGreaterThanOrEqual(8, $names->count());
    }

    public function test_it_reads_whatever_is_on_the_schedule_with_expression_and_next_due(): void
    {
        $schedule = $this->emptySchedule();
        $schedule->exec('echo one')->dailyAt('04:15')->name('First');
        $schedule->call(fn () => null)->hourly()->name('Second');

        $this->travelTo(CarbonImmutable::parse('2026-12-03 10:30:00', 'UTC'));

        $all = app(ScheduleInspector::class)->all()->values();

        $this->assertCount(2, $all);
        $this->assertSame('First', $all[0]->name);
        $this->assertSame('15 4 * * *', $all[0]->expression);
        $this->assertSame('2026-12-04 04:15:00', $all[0]->nextDue()->toDateTimeString());
        $this->assertSame('echo one', $all[0]->command);
        $this->assertTrue($all[1]->isCallback());
        $this->assertSame('2026-12-03 11:00:00', $all[1]->nextDue()->toDateTimeString());
    }

    public function test_identical_tasks_get_distinct_stable_keys(): void
    {
        $schedule = $this->emptySchedule();
        $schedule->exec('echo same')->everyMinute();
        $schedule->exec('echo same')->everyMinute();

        $first = app(ScheduleInspector::class)->all()->keys()->all();
        $second = app(ScheduleInspector::class)->all()->keys()->all();

        $this->assertCount(2, array_unique($first));
        $this->assertSame($first, $second);
    }

    public function test_sync_adds_updates_and_deactivates_without_losing_history(): void
    {
        $schedule = $this->emptySchedule();
        $schedule->exec('echo a')->hourly()->name('A');
        $schedule->exec('echo b')->daily()->name('B');

        app(SyncTaskStates::class)->handle();
        $this->assertSame(2, TaskState::query()->where('is_active', true)->count());

        $this->emptySchedule()->exec('echo a')->hourly()->name('Renamed A');
        app(SyncTaskStates::class)->handle();

        $this->assertSame('Renamed A', TaskState::query()->where('command', 'echo a')->value('name'));
        $this->assertFalse((bool) TaskState::query()->where('command', 'echo b')->value('is_active'));
        $this->assertSame(2, TaskState::query()->count());
    }
}
