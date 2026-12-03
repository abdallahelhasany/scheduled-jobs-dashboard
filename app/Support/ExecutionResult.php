<?php

namespace App\Support;

final class ExecutionResult
{
    public function __construct(
        public readonly int $exitCode,
        public readonly string $output,
        public readonly int $durationMs,
    ) {}
}
