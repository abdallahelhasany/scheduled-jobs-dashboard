<?php

namespace App\Actions;

use App\Models\TaskState;
use App\Services\ScheduleInspector;
use App\Support\TaskDefinition;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mirrors the live schedule into task_states: new tasks are added, changed
 * expressions updated, and tasks that left the schedule are marked inactive
 * (their history stays).
 */
class SyncTaskStates
{
    public function __construct(private readonly ScheduleInspector $inspector) {}

    /**
     * @return Collection<string, TaskState> keyed by task key
     */
    public function handle(): Collection
    {
        $definitions = $this->inspector->all();

        DB::transaction(function () use ($definitions) {
            $existing = TaskState::query()->pluck('task_key')->all();
            $now = now();

            $new = $definitions
                ->reject(fn (TaskDefinition $definition) => in_array($definition->key, $existing, true))
                ->map(fn (TaskDefinition $definition) => $this->attributes($definition) + [
                    'task_key' => $definition->key,
                    'first_seen_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->values()
                ->all();

            // A concurrent request may insert the same row first; the unique key makes that harmless.
            if ($new !== []) {
                TaskState::query()->insertOrIgnore($new);
            }

            foreach ($definitions as $definition) {
                TaskState::query()->where('task_key', $definition->key)->update(
                    $this->attributes($definition) + ['updated_at' => $now]
                );
            }

            TaskState::query()->whereNotIn('task_key', $definitions->keys()->all())->update(['is_active' => false]);
        });

        return TaskState::query()->get()->keyBy('task_key');
    }

    public function ensure(TaskDefinition $definition): TaskState
    {
        TaskState::query()->insertOrIgnore($this->attributes($definition) + [
            'task_key' => $definition->key,
            'first_seen_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return TaskState::query()->where('task_key', $definition->key)->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(TaskDefinition $definition): array
    {
        return [
            'name' => $definition->name,
            'command' => $definition->command,
            'expression' => $definition->expression,
            'timezone' => $definition->timezone,
            'is_active' => true,
        ];
    }
}
