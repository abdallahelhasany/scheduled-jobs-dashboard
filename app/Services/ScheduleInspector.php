<?php

namespace App\Services;

use App\Support\TaskDefinition;
use Illuminate\Console\Application as ConsoleApplication;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Collection;

/**
 * Reads the tasks the scheduler really has. Nothing here is a hardcoded list.
 */
class ScheduleInspector
{
    public function __construct(private readonly Schedule $schedule) {}

    /**
     * @return Collection<string, TaskDefinition> keyed by task key
     */
    public function all(): Collection
    {
        $seen = [];
        $definitions = [];

        foreach ($this->schedule->events() as $event) {
            $identity = $this->identity($event);
            $seen[$identity] = ($seen[$identity] ?? 0) + 1;
            $key = sha1($identity.($seen[$identity] > 1 ? '#'.$seen[$identity] : ''));

            $definitions[$key] = new TaskDefinition(
                key: $key,
                name: $this->name($event),
                command: $this->command($event),
                expression: $event->expression,
                timezone: $this->timezone($event),
                event: $event,
            );
        }

        return collect($definitions);
    }

    public function find(string $key): ?TaskDefinition
    {
        return $this->all()->get($key);
    }

    public function forEvent(Event $event): ?TaskDefinition
    {
        return $this->all()->first(fn (TaskDefinition $definition) => $definition->event === $event);
    }

    private function identity(Event $event): string
    {
        return $event->expression.'|'.($this->command($event) ?? $this->name($event));
    }

    private function name(Event $event): string
    {
        if (is_string($event->description) && $event->description !== '') {
            return $event->description;
        }

        return $this->command($event) ?? $event->getSummaryForDisplay();
    }

    private function command(Event $event): ?string
    {
        if ($event->command === null || $event->command === '') {
            return null;
        }

        return trim(str_replace(
            [ConsoleApplication::phpBinary(), ConsoleApplication::artisanBinary()],
            ['php', 'artisan'],
            $event->command,
        ));
    }

    private function timezone(Event $event): string
    {
        $zone = $event->timezone;

        if ($zone instanceof \DateTimeZone) {
            return $zone->getName();
        }

        return $zone ?: (string) config('app.timezone');
    }
}
