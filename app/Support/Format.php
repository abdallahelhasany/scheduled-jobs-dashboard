<?php

namespace App\Support;

final class Format
{
    public static function duration(?int $milliseconds): string
    {
        if ($milliseconds === null) {
            return '-';
        }

        if ($milliseconds < 1000) {
            return $milliseconds.' ms';
        }

        $seconds = $milliseconds / 1000;

        if ($seconds < 60) {
            return rtrim(rtrim(number_format($seconds, 1), '0'), '.').' s';
        }

        $minutes = intdiv((int) $seconds, 60);

        return $minutes.' min '.((int) $seconds % 60).' s';
    }
}
