<?php

namespace App\Enums;

enum RunStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Success = 'success';
    case Failed = 'failed';

    public function isFinished(): bool
    {
        return $this === self::Success || $this === self::Failed;
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Success => 'ok',
            self::Failed => 'danger',
            self::Running => 'brand',
            self::Queued => 'muted',
        };
    }
}
