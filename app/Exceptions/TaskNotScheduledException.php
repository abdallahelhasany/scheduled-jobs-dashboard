<?php

namespace App\Exceptions;

use RuntimeException;

class TaskNotScheduledException extends RuntimeException
{
    public static function forName(string $name): self
    {
        return new self("\"{$name}\" is no longer in the schedule, so it cannot be run from here.");
    }
}
