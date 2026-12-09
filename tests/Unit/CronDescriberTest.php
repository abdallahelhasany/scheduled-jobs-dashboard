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
            'every minute as a step of one' => ['*/1 * * * *', 'Every minute'],
            'hourly at minute' => ['0 * * * *', 'Every hour at minute 0'],
            'hourly at 15' => ['15 * * * *', 'Every hour at minute 15'],
            'every two hours' => ['0 */2 * * *', 'Every 2 hours'],
            'every hour as a step of one' => ['30 */1 * * *', 'Every hour at minute 30'],
            'daily' => ['30 3 * * *', 'Every day at 03:30'],
            'weekly' => ['0 7 * * 1', 'Every Monday at 07:00'],
            'sunday as 7' => ['0 7 * * 7', 'Every Sunday at 07:00'],
            'weekdays' => ['0 9 * * 1-5', 'Every weekday at 09:00'],
            'two days' => ['0 9 * * 1,3', 'Every Monday, Wednesday at 09:00'],
            'the same day twice' => ['0 7 * * 0,7', 'Every Sunday at 07:00'],
            'named days' => ['0 7 * * mon,wed', 'Every Monday, Wednesday at 07:00'],
            'named weekday range' => ['0 9 * * MON-FRI', 'Every weekday at 09:00'],
            'day range' => ['0 9 * * 1-3', 'Every Monday through Wednesday at 09:00'],
            'whole week' => ['0 9 * * 0-6', 'Every day at 09:00'],
            'monthly' => ['0 0 1 * *', 'Day 1 of every month at 00:00'],
            'monthly in a month' => ['0 0 1 6 *', 'Day 1 of June at 00:00'],
            'monthly in a named month' => ['0 0 1 DEC *', 'Day 1 of December at 00:00'],
            'daily in june' => ['30 3 * 6 *', 'Every day at 03:30 in June'],
            'weekly in a month' => ['0 9 * 12 1', 'Every Monday at 09:00 in December'],
            'every ten minutes in a month' => ['*/10 * * jun *', 'Every 10 minutes in June'],
            'hourly in a month' => ['15 * * 6 *', 'Every hour at minute 15 in June'],
            'unknown shape' => ['5,35 8-18 * * *', 'Cron 5,35 8-18 * * *'],
            'month range' => ['0 0 1 6-8 *', 'Cron 0 0 1 6-8 *'],
            'month step' => ['0 0 1 */3 *', 'Cron 0 0 1 */3 *'],
            'impossible month' => ['0 0 1 13 *', 'Cron 0 0 1 13 *'],
            'impossible day' => ['0 0 0 * *', 'Cron 0 0 0 * *'],
            'unknown day' => ['0 9 * * 8', 'Cron 0 9 * * 8'],
            'wrong field count' => ['* * * *', 'Cron * * * *'],
        ];
    }

    #[DataProvider('expressions')]
    public function test_it_describes_cron_expressions(string $expression, string $expected): void
    {
        $this->assertSame($expected, (new CronDescriber)->describe($expression));
    }
}
