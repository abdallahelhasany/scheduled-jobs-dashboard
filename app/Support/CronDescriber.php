<?php

namespace App\Support;

/**
 * Turns the common cron shapes into plain words. Anything it does not
 * recognise is shown as the raw expression rather than guessed at.
 */
final class CronDescriber
{
    private const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public function describe(string $expression): string
    {
        $parts = preg_split('/\s+/', trim($expression)) ?: [];

        if (count($parts) !== 5) {
            return 'Cron '.trim($expression);
        }

        [$minute, $hour, $dom, $month, $dow] = $parts;

        if ($month !== '*') {
            return 'Cron '.trim($expression);
        }

        if ($hour === '*' && $dom === '*' && $dow === '*') {
            if ($minute === '*') {
                return 'Every minute';
            }

            if (preg_match('/^\*\/(\d+)$/', $minute, $m)) {
                return $m[1] === '1' ? 'Every minute' : "Every {$m[1]} minutes";
            }

            if (ctype_digit($minute)) {
                return 'Every hour at minute '.(int) $minute;
            }
        }

        if (ctype_digit($minute) && $dom === '*' && $dow === '*' && preg_match('/^\*\/(\d+)$/', $hour, $m)) {
            $every = $m[1] === '1' ? 'Every hour' : "Every {$m[1]} hours";

            return $every.($minute === '0' ? '' : ' at minute '.(int) $minute);
        }

        if (! ctype_digit($minute) || ! ctype_digit($hour)) {
            return 'Cron '.trim($expression);
        }

        $time = sprintf('%02d:%02d', (int) $hour, (int) $minute);

        if ($dom === '*' && $dow === '*') {
            return "Every day at {$time}";
        }

        if ($dom === '*') {
            $days = $this->days($dow);

            return $days === null ? 'Cron '.trim($expression) : "{$days} at {$time}";
        }

        if ($dow === '*' && ctype_digit($dom)) {
            return 'Day '.(int) $dom." of every month at {$time}";
        }

        return 'Cron '.trim($expression);
    }

    private function days(string $field): ?string
    {
        if ($field === '1-5') {
            return 'Every weekday';
        }

        $names = [];

        foreach (explode(',', $field) as $item) {
            if (! ctype_digit($item) || (int) $item > 7) {
                return null;
            }

            $names[] = self::DAYS[(int) $item];
        }

        return 'Every '.implode(', ', $names);
    }
}
