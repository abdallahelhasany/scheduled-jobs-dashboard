<?php

namespace Tests\Feature;

use App\Actions\ExecuteTaskRun;
use App\Actions\SyncTaskStates;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Jobs\RunScheduledTaskJob;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\UsesTestSchedule;
use Tests\TestCase;

class ManualRunTest extends TestCase
{
    use RefreshDatabase, UsesTestSchedule;

    private function taskFor(string $command, string $name = 'Echo'): TaskState
    {
        $this->emptySchedule()->exec($command)->name($name);
        app(SyncTaskStates::class)->handle();

        return TaskState::query()->where('name', $name)->firstOrFail();
    }

    public function test_run_now_queues_a_job_and_does_not_execute_inline(): void
    {
        Queue::fake();
        $marker = storage_path('framework/testing/inline-marker');
        @mkdir(dirname($marker), 0777, true);
        @unlink($marker);
        $state = $this->taskFor('touch '.escapeshellarg($marker));

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('tasks.run', $state), ['note' => 'checking after deploy'])
            ->assertRedirect();

        Queue::assertPushed(RunScheduledTaskJob::class, 1);
        $run = TaskRun::query()->sole();
        $this->assertSame(RunStatus::Queued, $run->status);
        $this->assertSame(RunTrigger::Manual, $run->trigger);
        $this->assertSame('checking after deploy', $run->note);
        $this->assertNull($run->output);
        $this->assertNull($run->exit_code);
        $this->assertFileDoesNotExist($marker);
    }

    public function test_the_worker_updates_the_run_record_when_it_finishes(): void
    {
        $state = $this->taskFor('echo from worker; exit 0');

        $this->actingAs(User::factory()->admin()->create())->post(route('tasks.run', $state));

        // The sync queue driver in the test environment runs the job right after the response.
        $run = TaskRun::query()->sole();
        $this->assertSame(RunStatus::Success, $run->status);
        $this->assertSame("from worker\n", $run->output);
        $this->assertSame(0, $run->exit_code);
        $this->assertNotNull($run->finished_at);
        $this->assertSame('success', $state->fresh()->last_status);
    }

    public function test_a_failing_manual_run_captures_exit_code_and_counts_toward_the_streak(): void
    {
        $state = $this->taskFor('echo bad >&2; exit 4');

        $this->actingAs(User::factory()->admin()->create())->post(route('tasks.run', $state));

        $run = TaskRun::query()->sole();
        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertSame(4, $run->exit_code);
        $this->assertStringContainsString('bad', $run->output);
        $this->assertSame(1, $state->fresh()->failure_streak);
    }

    public function test_a_viewer_and_a_guest_cannot_run_tasks(): void
    {
        Queue::fake();
        $state = $this->taskFor('echo hi');

        $this->post(route('tasks.run', $state))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post(route('tasks.run', $state))->assertForbidden();

        Queue::assertNothingPushed();
        $this->assertSame(0, TaskRun::query()->count());
    }

    public function test_the_note_is_validated(): void
    {
        Queue::fake();
        $state = $this->taskFor('echo hi');

        $this->actingAs(User::factory()->admin()->create())
            ->from('/')
            ->post(route('tasks.run', $state), ['note' => str_repeat('x', 201)])
            ->assertSessionHasErrors('note');

        Queue::assertNothingPushed();
    }

    public function test_re_run_of_a_past_run_creates_a_new_linked_run(): void
    {
        Queue::fake();
        $admin = User::factory()->admin()->create();
        $state = $this->taskFor('echo again');
        $past = TaskRun::query()->create([
            'task_key' => $state->task_key, 'trigger' => RunTrigger::Scheduled, 'status' => RunStatus::Failed,
            'exit_code' => 1, 'occurred_at' => now()->subHour(), 'started_at' => now()->subHour(),
            'finished_at' => now()->subHour(), 'duration_ms' => 10,
        ]);

        $this->actingAs($admin)->post(route('runs.rerun', $past))->assertRedirect();

        Queue::assertPushed(RunScheduledTaskJob::class, 1);
        $new = TaskRun::query()->where('id', '!=', $past->id)->sole();
        $this->assertSame($past->id, $new->rerun_of_id);
        $this->assertSame(RunTrigger::Rerun, $new->trigger);
        $this->assertSame(RunStatus::Queued, $new->status);
        $this->assertSame($admin->id, $new->user_id);
        $this->assertSame(RunStatus::Failed, $past->fresh()->status);
    }

    public function test_a_run_that_has_not_finished_cannot_be_re_run_and_viewers_cannot_either(): void
    {
        Queue::fake();
        $state = $this->taskFor('echo hi');
        $running = TaskRun::query()->create([
            'task_key' => $state->task_key, 'trigger' => RunTrigger::Manual, 'status' => RunStatus::Running, 'occurred_at' => now(),
        ]);
        $done = TaskRun::query()->create([
            'task_key' => $state->task_key, 'trigger' => RunTrigger::Manual, 'status' => RunStatus::Success, 'occurred_at' => now(),
        ]);

        $this->actingAs(User::factory()->admin()->create())->post(route('runs.rerun', $running))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('runs.rerun', $done))->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_re_run_of_a_task_that_left_the_schedule_is_refused_cleanly(): void
    {
        Queue::fake();
        $state = $this->taskFor('echo gone');
        $past = TaskRun::query()->create([
            'task_key' => $state->task_key, 'trigger' => RunTrigger::Scheduled, 'status' => RunStatus::Success,
            'exit_code' => 0, 'occurred_at' => now()->subHour(),
        ]);
        $this->emptySchedule();

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('dashboard'))
            ->post(route('runs.rerun', $past))
            ->assertSessionHasErrors('run');

        Queue::assertNothingPushed();
        $this->assertSame(1, TaskRun::query()->count());
    }

    public function test_a_duplicate_delivery_of_the_job_executes_the_task_once(): void
    {
        Queue::fake();
        $file = storage_path('framework/testing/dup-count');
        @mkdir(dirname($file), 0777, true);
        @unlink($file);
        $state = $this->taskFor('echo x >> '.escapeshellarg($file));
        $this->actingAs(User::factory()->admin()->create())->post(route('tasks.run', $state));
        $run = TaskRun::query()->sole();

        $action = app(ExecuteTaskRun::class);
        $action->handle($run->id);
        $action->handle($run->id);

        $this->assertCount(1, file($file));
        $this->assertSame(RunStatus::Success, $run->fresh()->status);
        @unlink($file);
    }

    public function test_a_manual_run_of_a_callback_task_captures_output_and_exceptions(): void
    {
        $schedule = $this->emptySchedule();
        $schedule->call(function () {
            echo 'callback output';
        })->name('Callback ok');
        $schedule->call(function () {
            throw new \LogicException('callback exploded');
        })->name('Callback bad');
        app(SyncTaskStates::class)->handle();
        $admin = User::factory()->admin()->create();

        foreach (TaskState::query()->get() as $state) {
            $this->actingAs($admin)->post(route('tasks.run', $state));
        }

        $ok = TaskRun::query()->whereRelation('state', 'name', 'Callback ok')->sole();
        $bad = TaskRun::query()->whereRelation('state', 'name', 'Callback bad')->sole();
        $this->assertSame('callback output', $ok->output);
        $this->assertSame(RunStatus::Failed, $bad->status);
        $this->assertStringContainsString('callback exploded', $bad->output);
    }

    public function test_a_job_that_crashes_marks_the_run_failed(): void
    {
        Queue::fake();
        $state = $this->taskFor('echo hi');
        $run = TaskRun::query()->create([
            'task_key' => $state->task_key, 'trigger' => RunTrigger::Manual, 'status' => RunStatus::Running,
            'occurred_at' => now(), 'started_at' => now(),
        ]);

        (new RunScheduledTaskJob($run->id))->failed(new \RuntimeException('worker died'));

        $run->refresh();
        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertStringContainsString('worker died', $run->output);
    }

    public function test_output_is_truncated_at_the_configured_limit(): void
    {
        config(['jobs-dashboard.output_limit_bytes' => 100]);
        $state = $this->taskFor('head -c 5000 /dev/zero | tr "\\0" "a"');

        $this->actingAs(User::factory()->admin()->create())->post(route('tasks.run', $state));

        $run = TaskRun::query()->sole();
        $this->assertSame(100, strlen($run->output));
        $this->assertTrue($run->output_truncated);
    }

    public function test_a_command_past_the_timeout_is_killed_and_recorded_as_failed(): void
    {
        config(['jobs-dashboard.process_timeout' => 1]);
        $state = $this->taskFor('sleep 5');

        $this->actingAs(User::factory()->admin()->create())->post(route('tasks.run', $state));

        $run = TaskRun::query()->sole();
        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertSame(124, $run->exit_code);
        $this->assertStringContainsString('Killed after 1 seconds', $run->output);
    }
}
