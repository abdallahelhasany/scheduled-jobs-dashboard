<?php

namespace Tests\Unit;

use App\Support\CronDescriber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CronDescriberTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function expressions(): array
    {
        return [
            'every minute' => ['* * * * *', 'Every minute'],
            'every five minutes' => ['*/5 * * * *', 'Every 5 minutes'],
            'hourly at minute' => ['0 * * * *', 'Every hour at minute 0'],
            'hourly at 15' => ['15 * * * *', 'Every hour at minute 15'],
            'every two hours' => ['0 */2 * * *', 'Every 2 hours'],
            'daily' => ['30 3 * * *', 'Every day at 03:30'],
            'weekly' => ['0 7 * * 1', 'Every Monday at 07:00'],
            'sunday as 7' => ['0 7 * * 7', 'Every Sunday at 07:00'],
            'weekdays' => ['0 9 * * 1-5', 'Every weekday at 09:00'],
            'two days' => ['0 9 * * 1,3', 'Every Monday, Wednesday at 09:00'],
            'monthly' => ['0 0 1 * *', 'Day 1 of every month at 00:00'],
            'unknown shape' => ['5,35 8-18 * * *', 'Cron 5,35 8-18 * * *'],
            'with month' => ['0 0 1 6 *', 'Cron 0 0 1 6 *'],
            'wrong field count' => ['* * * *', 'Cron * * * *'],
        ];
    }

    #[DataProvider('expressions')]
    public function test_it_describes_cron_expressions(string $expression, string $expected): void
    {
        $this->assertSame($expected, (new CronDescriber)->describe($expression));
    }
}
