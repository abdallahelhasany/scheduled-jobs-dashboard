<?php

namespace App\Console\Commands;

use App\Actions\PruneRunHistory;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('jobs:prune-history {--days= : Retention in days (default from config)}')]
#[Description('Delete run history older than the retention window')]
class PruneHistory extends Command
{
    public function handle(PruneRunHistory $prune): int
    {
        $days = $this->option('days');
        $deleted = $prune->handle($days === null ? null : (int) $days);

        $this->info("Deleted {$deleted} runs.");

        return self::SUCCESS;
    }
}
