<?php

namespace App\Services;

use App\Actions\SyncTaskStates;
use App\Enums\RunStatus;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Support\CronDescriber;
use App\Support\MissedSlot;
use App\Support\TaskDefinition;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Assembles what the dashboard shows: every task in the live schedule joined
 * with its history summary, recent runs and missed-run flag.
 */
class TaskOverviewBuilder
{
    public const RECENT_RUNS = 24;

    public function __construct(
        private readonly ScheduleInspector $inspector,
        private readonly SyncTaskStates $sync,
        private readonly MissedRunDetector $detector,
        private readonly CronDescriber $describer,
    ) {}

    /**
     * @return array{rows: Collection<int, array<string, mixed>>, stats: array<string, int|float>}
     */
    public function build(): array
    {
        $states = $this->sync->handle();
        $definitions = $this->inspector->all();
        $missed = $this->detector->detect();

        $rows = $definitions->map(function (TaskDefinition $definition) use ($states, $missed) {
            /** @var TaskState $state */
            $state = $states->get($definition->key);

            return $this->row($definition, $state, $missed->get($definition->key));
        })->values();

        $since = now()->subDay();
        $recent = TaskRun::query()->finished()->where('occurred_at', '>=', $since)->get();

        return [
            'rows' => $rows,
            'stats' => [
                'tasks' => $rows->count(),
                'failing' => $rows->filter(fn ($row) => $row['state']->failure_streak > 0)->count(),
                'missed' => $rows->filter(fn ($row) => $row['missed'] !== null)->count(),
                'active' => TaskRun::query()->whereIn('status', [RunStatus::Queued->value, RunStatus::Running->value])->count(),
                'runs_24h' => $recent->count(),
                'failed_24h' => $recent->where('status', RunStatus::Failed)->count(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function row(TaskDefinition $definition, TaskState $state, ?MissedSlot $missed): array
    {
        return [
            'definition' => $definition,
            'state' => $state,
            'missed' => $missed,
            'schedule_text' => $this->describer->describe($definition->expression),
            'next_due' => $definition->nextDue(CarbonImmutable::now()),
            'recent' => $this->recentRuns($definition->key, self::RECENT_RUNS),
        ];
    }

    public function detail(TaskState $state): ?array
    {
        $definition = $this->inspector->find($state->task_key);

        if ($definition === null) {
            return null;
        }

        return $this->row($definition, $state, $this->detector->detect()->get($state->task_key));
    }

    /**
     * Oldest first, so charts read left to right.
     *
     * @return Collection<int, TaskRun>
     */
    public function recentRuns(string $taskKey, int $limit): Collection
    {
        return TaskRun::query()
            ->where('task_key', $taskKey)
            ->latestFirst()
            ->limit($limit)
            ->get(['id', 'task_key', 'status', 'trigger', 'exit_code', 'duration_ms', 'occurred_at', 'started_at'])
            ->reverse()
            ->values();
    }
}
