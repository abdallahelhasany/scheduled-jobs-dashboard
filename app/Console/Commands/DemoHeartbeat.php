<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('demo:heartbeat')]
#[Description('Sample task: confirm the database answers and report queue depth')]
class DemoHeartbeat extends Command
{
    public function handle(): int
    {
        $pending = DB::table('jobs')->count();

        $this->line("database ok, queue depth {$pending}");

        return self::SUCCESS;
    }
}
