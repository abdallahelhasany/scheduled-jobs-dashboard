<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;

/**
 * One entry of the application's Schedule, read live from the scheduler.
 */
final class TaskDefinition
{
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly ?string $command,
        public readonly string $expression,
        public readonly string $timezone,
        public readonly Event $event,
    ) {}

    public function isCallback(): bool
    {
        return $this->event instanceof CallbackEvent;
    }

    public function nextDue(?CarbonImmutable $from = null): CarbonImmutable
    {
        $next = $this->event->nextRunDate($from ?? CarbonImmutable::now(), 0, false);

        return CarbonImmutable::instance($next)->utc();
    }
}
