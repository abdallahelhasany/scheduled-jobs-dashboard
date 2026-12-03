<?php

namespace Tests\Concerns;

use Illuminate\Console\Scheduling\Schedule;
use ReflectionProperty;

trait UsesTestSchedule
{
    /**
     * The application's real schedule with its events removed, so a test
     * controls exactly which tasks exist.
     */
    protected function emptySchedule(): Schedule
    {
        $schedule = app(Schedule::class);
        (new ReflectionProperty($schedule, 'events'))->setValue($schedule, []);

        return $schedule;
    }
}
