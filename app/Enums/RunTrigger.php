<?php

namespace App\Enums;

enum RunTrigger: string
{
    case Scheduled = 'scheduled';
    case Manual = 'manual';
    case Rerun = 'rerun';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduler',
            self::Manual => 'Run now',
            self::Rerun => 'Re-run',
        };
    }
}
