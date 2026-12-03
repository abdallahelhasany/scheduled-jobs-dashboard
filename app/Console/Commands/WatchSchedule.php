<?php

namespace App\Console\Commands;

use App\Actions\ReapStaleRuns;
use App\Actions\RecordMissedRuns;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('jobs:watch')]
#[Description('Detect missed scheduled runs and close runs that never finished')]
class WatchSchedule extends Command
{
    public function handle(RecordMissedRuns $missed, ReapStaleRuns $reaper): int
    {
        $slots = $missed->handle();
        $reaped = $reaper->handle();

        foreach ($slots as $slot) {
            $this->warn("Missed: {$slot->name} (due {$slot->dueAt->toDateTimeString()} UTC)");
        }

        $this->info("{$slots->count()} missed, {$reaped} stale runs closed.");

        return self::SUCCESS;
    }
}
