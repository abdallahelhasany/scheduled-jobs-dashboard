<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class MissedSlot
{
    public function __construct(
        public readonly string $taskKey,
        public readonly string $name,
        public readonly CarbonImmutable $dueAt,
    ) {}
}
