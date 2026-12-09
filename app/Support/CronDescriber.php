<?php

namespace App\Support;

/**
 * Turns the common cron shapes into plain words. Anything it does not
 * recognise is shown as the raw expression rather than guessed at.
 */
final class CronDescriber
{
    private const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    private const MONTHS = [
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    ];

    public function describe(string $expression): string
    {
        $parts = preg_split('/\s+/', trim($expression)) ?: [];

        if (count($parts) !== 5) {
            return 'Cron '.trim($expression);
        }

        [$minute, $hour, $dom, $month, $dow] = $parts;

        $monthLabel = $this->monthLabel($month);

        if ($monthLabel === false) {
            return 'Cron '.trim($expression);
        }

        $suffix = $monthLabel === null ? '' : ' in '.$monthLabel;

        if ($hour === '*' && $dom === '*' && $dow === '*') {
            if ($minute === '*') {
                return 'Every minute'.$suffix;
            }

            if (preg_match('/^\*\/(\d+)$/', $minute, $m)) {
                return ((int) $m[1] === 1 ? 'Every minute' : 'Every '.(int) $m[1].' minutes').$suffix;
            }

            if (ctype_digit($minute)) {
                return 'Every hour at minute '.(int) $minute.$suffix;
            }
        }

        if (ctype_digit($minute) && $dom === '*' && $dow === '*' && preg_match('/^\*\/(\d+)$/', $hour, $m)) {
            $every = (int) $m[1] === 1 ? 'Every hour' : 'Every '.(int) $m[1].' hours';

            return $every.($minute === '0' ? '' : ' at minute '.(int) $minute).$suffix;
        }

        if (! ctype_digit($minute) || ! ctype_digit($hour)) {
            return 'Cron '.trim($expression);
        }

        $time = sprintf('%02d:%02d', (int) $hour, (int) $minute);

        if ($dom === '*' && $dow === '*') {
            return "Every day at {$time}{$suffix}";
        }

        if ($dom === '*') {
            $days = $this->days($dow);

            return $days === null ? 'Cron '.trim($expression) : "{$days} at {$time}{$suffix}";
        }

        if ($dow === '*' && ctype_digit($dom) && (int) $dom >= 1 && (int) $dom <= 31) {
            $monthPart = $monthLabel === null ? 'every month' : $monthLabel;

            return 'Day '.(int) $dom." of {$monthPart} at {$time}";
        }

        return 'Cron '.trim($expression);
    }

    /**
     * The month field as a label: null when the schedule runs every month,
     * false when the field is a shape we do not describe.
     */
    private function monthLabel(string $field): string|null|false
    {
        if ($field === '*') {
            return null;
        }

        if (ctype_digit($field)) {
            return self::MONTHS[(int) $field] ?? false;
        }

        $number = $this->monthNumber($field);

        return $number === null ? false : self::MONTHS[$number];
    }

    private function monthNumber(string $field): ?int
    {
        $field = strtolower($field);

        foreach (self::MONTHS as $number => $label) {
            if ($field === strtolower($label) || $field === strtolower(substr($label, 0, 3))) {
                return $number;
            }
        }

        return null;
    }

    private function days(string $field): ?string
    {
        if (str_contains($field, '-')) {
            [$from, $to] = array_pad(explode('-', $field, 2), 2, null);
            $start = $from === null ? null : $this->dayNumber($from);
            $end = $to === null ? null : $this->dayNumber($to);

            if ($start === null || $end === null || $start > $end) {
                return null;
            }

            if ($start === 1 && $end === 5) {
                return 'Every weekday';
            }

            if ($start === 0 && $end === 6) {
                return 'Every day';
            }

            return 'Every '.self::DAYS[$start].' through '.self::DAYS[$end];
        }

        $names = [];

        foreach (explode(',', $field) as $item) {
            $day = $this->dayNumber($item);

            if ($day === null) {
                return null;
            }

            $names[self::DAYS[$day]] = true;
        }

        return 'Every '.implode(', ', array_keys($names));
    }

    private function dayNumber(string $field): ?int
    {
        $field = strtolower(trim($field));

        if (ctype_digit($field)) {
            return (int) $field <= 7 ? (int) $field : null;
        }

        foreach (self::DAYS as $number => $label) {
            if ($field === strtolower($label) || $field === strtolower(substr($label, 0, 3))) {
                return $number;
            }
        }

        return null;
    }
}
