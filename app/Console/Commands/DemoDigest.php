<?php

namespace App\Console\Commands;

use App\Enums\RunStatus;
use App\Models\TaskRun;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('reports:digest {period=daily : daily or weekly}')]
#[Description('Sample task: summarise scheduled run results for the period')]
class DemoDigest extends Command
{
    public function handle(): int
    {
        $period = $this->argument('period');

        if (! in_array($period, ['daily', 'weekly'], true)) {
            $this->error('Period must be daily or weekly.');

            return self::INVALID;
        }

        $since = $period === 'weekly' ? now()->subWeek() : now()->subDay();
        $runs = TaskRun::query()->finished()->where('occurred_at', '>=', $since)->get();
        $failed = $runs->where('status', RunStatus::Failed)->count();

        $this->line(ucfirst($period).' digest: '.$runs->count()." runs, {$failed} failed.");

        return self::SUCCESS;
    }
}
