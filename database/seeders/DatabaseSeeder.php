<?php

namespace Database\Seeders;

use App\Actions\SyncTaskStates;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Models\User;
use App\Services\ScheduleInspector;
use App\Services\TaskStateRefresher;
use Carbon\CarbonImmutable;
use Cron\CronExpression;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(['email' => 'admin@example.test'], [
            'name' => 'Demo Admin', 'password' => Hash::make('password'), 'is_admin' => true,
        ]);
        User::query()->updateOrCreate(['email' => 'viewer@example.test'], [
            'name' => 'Demo Viewer', 'password' => Hash::make('password'), 'is_admin' => false,
        ]);

        app(SyncTaskStates::class)->handle();

        DB::transaction(function () use ($admin) {
            $now = CarbonImmutable::now();
            TaskRun::query()->delete();
            TaskState::query()->update(['first_seen_at' => $now->subDays(30)]);

            foreach (app(ScheduleInspector::class)->all() as $definition) {
                $this->history($definition->key, $definition->name, $definition->expression, $definition->timezone, $now);
            }

            $feed = $this->keyByName('Sync partner feed');
            $this->record($feed, RunTrigger::Manual, RunStatus::Failed, $now->subHours(2), 1900, 1, "Connecting to feed.partner.test ...\nConnection refused: feed.partner.test:443", $admin);
            $this->record($feed, RunTrigger::Rerun, RunStatus::Failed, $now->subHour(), 1800, 1, "Connecting to feed.partner.test ...\nConnection refused: feed.partner.test:443", $admin);

            $refresher = app(TaskStateRefresher::class);
            TaskState::query()->pluck('task_key')->each(fn (string $key) => $refresher->refresh($key));
        });
    }

    private function history(string $key, string $name, string $expression, string $timezone, CarbonImmutable $now): void
    {
        mt_srand(crc32($key));
        $cron = new CronExpression($expression);
        $slots = [];
        $cursor = $now;
        $count = str_contains($expression, '* * 1') ? 8 : 24;

        for ($i = 0; $i < $count; $i++) {
            $slot = CarbonImmutable::instance($cron->getPreviousRunDate($cursor, 0, $i === 0, $timezone))->utc();
            $slots[] = $slot;
            $cursor = $slot;
        }

        // Rotate export files stopped firing three slots ago: the dashboard shows it as a missed run.
        if ($name === 'Rotate export files') {
            $slots = array_slice($slots, 3);
        }

        foreach (array_reverse($slots, true) as $index => $slot) {
            $failed = $name === 'Sync partner feed' ? ($index < 3 || $index === 9) : ($name === 'Daily digest' && $index === 4);
            $base = match ($name) {
                'Sync partner feed' => 2400,
                'Rotate export files' => 600,
                'Daily digest' => 4200,
                'Weekly digest' => 5200,
                'Prune run history' => 900,
                default => 300,
            };

            $this->record(
                $key,
                RunTrigger::Scheduled,
                $failed ? RunStatus::Failed : RunStatus::Success,
                $slot->addSeconds(mt_rand(0, 2)),
                $failed ? (int) ($base * 0.6) : $base + mt_rand(-$base / 4, $base / 3),
                $failed ? 1 : 0,
                $this->output($name, $failed),
            );
        }
    }

    private function record(string $key, RunTrigger $trigger, RunStatus $status, CarbonImmutable $at, int $durationMs, int $exit, string $output, ?User $user = null): void
    {
        TaskRun::query()->create([
            'task_key' => $key,
            'trigger' => $trigger,
            'status' => $status,
            'exit_code' => $exit,
            'output' => $output,
            'occurred_at' => $at,
            'started_at' => $at,
            'finished_at' => $at->addMilliseconds($durationMs),
            'duration_ms' => max(20, $durationMs),
            'user_id' => $user?->id,
        ]);
    }

    private function output(string $name, bool $failed): string
    {
        return match (true) {
            $name === 'Sync partner feed' && $failed => "Connecting to feed.partner.test ...\nConnection refused: feed.partner.test:443",
            $name === 'Sync partner feed' => "Connecting to feed.partner.test ...\nFetched 128 items, 3 changed.",
            $name === 'Daily digest' && $failed => 'SQLSTATE[HY000]: General error: 5 database is locked',
            $name === 'Daily digest' => 'Daily digest: 312 runs, 4 failed.',
            $name === 'Weekly digest' => 'Weekly digest: 2184 runs, 21 failed.',
            $name === 'Rotate export files' => 'Removed 2 of 9 export files.',
            $name === 'Heartbeat' => 'database ok, queue depth 0',
            $name === 'Warm cache' => 'Cache warmed',
            $name === 'Prune run history' => 'Deleted 14 runs.',
            default => '0 missed, 0 stale runs closed.',
        };
    }

    private function keyByName(string $name): string
    {
        return TaskState::query()->where('name', $name)->value('task_key');
    }
}
