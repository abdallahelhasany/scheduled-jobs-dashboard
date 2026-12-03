<?php

namespace App\Services;

use App\Enums\RunTrigger;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Support\MissedSlot;
use Carbon\CarbonImmutable;
use Cron\CronExpression;
use Illuminate\Support\Collection;

/**
 * A task is missed when its most recent due time is older than the grace period
 * and the scheduler recorded no run at or after that time. Manual runs do not
 * count: the question is whether the scheduler itself fired the task.
 */
class MissedRunDetector
{
    public function __construct(private readonly ScheduleInspector $inspector) {}

    /**
     * @return Collection<string, MissedSlot> keyed by task key
     */
    public function detect(?CarbonImmutable $now = null): Collection
    {
        $now ??= CarbonImmutable::now();
        $grace = (int) config('jobs-dashboard.missed_grace_seconds');
        $firstSeen = TaskState::query()->pluck('first_seen_at', 'task_key');

        $missed = [];

        foreach ($this->inspector->all() as $definition) {
            if (! $definition->event->runsInEnvironment(app()->environment())) {
                continue;
            }

            $seenAt = $firstSeen->get($definition->key);

            if ($seenAt === null) {
                continue;
            }

            $due = CarbonImmutable::instance(
                (new CronExpression($definition->expression))->getPreviousRunDate($now, 0, true, $definition->timezone)
            )->utc();

            if ($due->addSeconds($grace)->greaterThan($now) || $seenAt->greaterThan($due)) {
                continue;
            }

            $ran = TaskRun::query()
                ->where('task_key', $definition->key)
                ->where('trigger', RunTrigger::Scheduled->value)
                ->where('occurred_at', '>=', $due)
                ->exists();

            if (! $ran) {
                $missed[$definition->key] = new MissedSlot($definition->key, $definition->name, $due);
            }
        }

        return collect($missed);
    }
}
