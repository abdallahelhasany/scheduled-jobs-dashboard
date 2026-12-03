<?php

namespace Tests\Feature;

use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Notifications\TaskFailedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\UsesTestSchedule;
use Tests\TestCase;

class ScheduledRunRecordingTest extends TestCase
{
    use RefreshDatabase, UsesTestSchedule;

    public function test_a_successful_run_records_exit_code_output_and_duration(): void
    {
        $this->emptySchedule()->exec('echo hello')->name('Echo');

        Artisan::call('schedule:run');

        $run = TaskRun::query()->sole();
        $this->assertSame(RunStatus::Success, $run->status);
        $this->assertSame(RunTrigger::Scheduled, $run->trigger);
        $this->assertSame(0, $run->exit_code);
        $this->assertSame("hello\n", $run->output);
        $this->assertNotNull($run->started_at);
        $this->assertNotNull($run->finished_at);
        $this->assertGreaterThanOrEqual(0, $run->duration_ms);

        $state = TaskState::query()->sole();
        $this->assertSame('success', $state->last_status);
        $this->assertSame($run->id, $state->last_run_id);
        $this->assertSame(0, $state->failure_streak);
    }

    public function test_a_failing_command_records_its_exit_code_and_stderr(): void
    {
        $this->emptySchedule()->exec('(echo partial; echo problem >&2; exit 3)')->name('Broken');

        Artisan::call('schedule:run');

        $run = TaskRun::query()->sole();
        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertSame(3, $run->exit_code);
        $this->assertStringContainsString('partial', $run->output);
        $this->assertStringContainsString('problem', $run->output);
        $this->assertSame(1, TaskState::query()->sole()->failure_streak);
    }

    public function test_a_callback_task_records_printed_output_and_a_thrown_exception(): void
    {
        $schedule = $this->emptySchedule();
        $schedule->call(function () {
            echo 'warming';
        })->name('Quiet callback');
        $schedule->call(function () {
            echo 'before boom';
            throw new \RuntimeException('boom');
        })->name('Broken callback');

        Artisan::call('schedule:run');

        $ok = TaskRun::query()->whereRelation('state', 'name', 'Quiet callback')->sole();
        $bad = TaskRun::query()->whereRelation('state', 'name', 'Broken callback')->sole();

        $this->assertSame(RunStatus::Success, $ok->status);
        $this->assertSame('warming', $ok->output);
        $this->assertSame(RunStatus::Failed, $bad->status);
        $this->assertSame(1, $bad->exit_code);
        $this->assertStringContainsString('before boom', $bad->output);
        $this->assertStringContainsString('boom', $bad->output);
    }

    public function test_the_failure_streak_counts_consecutive_failures_and_resets_on_success(): void
    {
        $flag = storage_path('framework/testing/streak-flag');
        @unlink($flag);
        $this->emptySchedule()->exec('test -f '.escapeshellarg($flag))->name('Flag check');

        foreach (range(1, 3) as $expected) {
            Artisan::call('schedule:run');
            $this->assertSame($expected, TaskState::query()->sole()->failure_streak);
        }

        @mkdir(dirname($flag), 0777, true);
        touch($flag);
        Artisan::call('schedule:run');

        $state = TaskState::query()->sole();
        $this->assertSame(0, $state->failure_streak);
        $this->assertSame('success', $state->last_status);

        @unlink($flag);
        Artisan::call('schedule:run');
        $this->assertSame(1, TaskState::query()->sole()->failure_streak);
        $this->assertSame(5, TaskRun::query()->count());
    }

    public function test_a_failure_notification_is_sent_once_per_streak(): void
    {
        Notification::fake();
        $this->emptySchedule()->exec('exit 1')->name('Always fails');

        Artisan::call('schedule:run');
        Artisan::call('schedule:run');
        Artisan::call('schedule:run');

        Notification::assertSentOnDemandTimes(TaskFailedNotification::class, 1);
        Notification::assertSentOnDemand(TaskFailedNotification::class, function ($notification, $channels, $notifiable) {
            return $notification->state->name === 'Always fails'
                && $notifiable->routes['mail'] === config('jobs-dashboard.notify.mail_to');
        });
    }

    public function test_a_success_never_notifies(): void
    {
        Notification::fake();
        $this->emptySchedule()->exec('true')->name('Fine');

        Artisan::call('schedule:run');

        Notification::assertNothingSent();
    }

    public function test_failure_alerts_go_to_mail_and_the_log_channel(): void
    {
        $log = storage_path('logs/notify-test.log');
        @unlink($log);
        config([
            'logging.channels.notify_test' => ['driver' => 'single', 'path' => $log],
            'jobs-dashboard.notify.log_channel' => 'notify_test',
            'jobs-dashboard.notify.channels' => ['mail', 'log'],
        ]);
        $this->emptySchedule()->exec('echo nope; exit 2')->name('Mail and log');

        Artisan::call('schedule:run');

        $messages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('Scheduled task failed: Mail and log', $messages[0]->getOriginalMessage()->getSubject());
        $this->assertFileExists($log);
        $this->assertStringContainsString('Scheduled task failed: Mail and log', file_get_contents($log));
        @unlink($log);
    }

    public function test_a_broken_recorder_never_stops_the_scheduled_task(): void
    {
        $marker = storage_path('framework/testing/ran-anyway');
        @mkdir(dirname($marker), 0777, true);
        @unlink($marker);
        $this->emptySchedule()->exec('touch '.escapeshellarg($marker))->name('Touch');

        Schema::drop('task_runs');
        Artisan::call('schedule:run');

        $this->assertFileExists($marker);
        @unlink($marker);
    }
}
