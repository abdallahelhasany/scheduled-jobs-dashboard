<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:sync-feed')]
#[Description('Sample task: pull a partner feed. Fails while DEMO_FEED_FAILS=true so the failure paths can be seen')]
class DemoSyncFeed extends Command
{
    public function handle(): int
    {
        $this->line('Connecting to feed.partner.test ...');

        if (config('jobs-dashboard.demo.feed_fails')) {
            $this->error('Connection refused: feed.partner.test:443');

            return self::FAILURE;
        }

        $this->line('Fetched 128 items, 3 changed.');

        return self::SUCCESS;
    }
}
