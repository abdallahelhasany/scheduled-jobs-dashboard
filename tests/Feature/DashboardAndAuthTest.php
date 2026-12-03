<?php

namespace Tests\Feature;

use App\Actions\SyncTaskStates;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Models\User;
use App\Services\TaskStateRefresher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsesTestSchedule;
use Tests\TestCase;

class DashboardAndAuthTest extends TestCase
{
    use RefreshDatabase, UsesTestSchedule;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_login_succeeds_and_fails_with_the_right_messages(): void
    {
        $user = User::factory()->create(['email' => 'ops@example.test']);

        $this->post(route('login.store'), ['email' => 'ops@example.test', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => 'ops@example.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        User::factory()->create(['email' => 'ops@example.test']);

        foreach (range(1, 5) as $i) {
            $this->post(route('login.store'), ['email' => 'ops@example.test', 'password' => 'nope']);
        }

        $this->post(route('login.store'), ['email' => 'ops@example.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create())->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_the_dashboard_shows_each_task_with_schedule_in_words_status_and_streak(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $schedule = $this->emptySchedule();
        $schedule->exec('echo a')->dailyAt('03:30')->name('Nightly export');
        $schedule->exec('echo b')->everyFiveMinutes()->name('Pinger');
        app(SyncTaskStates::class)->handle();
        $export = TaskState::query()->where('name', 'Nightly export')->sole();

        foreach (['2026-12-03 03:30:01', '2026-12-02 03:30:01'] as $at) {
            TaskRun::query()->create([
                'task_key' => $export->task_key, 'trigger' => RunTrigger::Scheduled, 'status' => RunStatus::Failed, 'exit_code' => 1,
                'occurred_at' => $at, 'started_at' => $at, 'finished_at' => $at, 'duration_ms' => 2500,
            ]);
        }
        app(TaskStateRefresher::class)->refresh($export->task_key);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Nightly export')
            ->assertSee('Every day at 03:30')
            ->assertSee('Every 5 minutes')
            ->assertSee('2.5 s')
            ->assertSee('Failed')
            ->assertSee('No runs')
            ->assertSee('Abdallah Elhasany | عبدالله الحسني', false)
            ->assertDontSee('Run now');
    }

    public function test_admins_see_the_run_now_button_and_viewers_do_not(): void
    {
        $this->emptySchedule()->exec('echo a')->hourly()->name('Hourly');

        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))->assertSee('Run now');
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee('Run now');
    }

    public function test_task_detail_lists_history_and_filters_by_status(): void
    {
        $this->emptySchedule()->exec('echo a')->hourly()->name('Hourly');
        app(SyncTaskStates::class)->handle();
        $state = TaskState::query()->sole();
        foreach ([RunStatus::Success, RunStatus::Failed] as $status) {
            TaskRun::query()->create([
                'task_key' => $state->task_key, 'trigger' => RunTrigger::Scheduled, 'status' => $status,
                'exit_code' => $status === RunStatus::Failed ? 9 : 0, 'occurred_at' => now(), 'started_at' => now(), 'finished_at' => now(), 'duration_ms' => 100,
            ]);
        }

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('tasks.show', $state))->assertOk()->assertSee('Run history')->assertSee('Success')->assertSee('Failed');

        $response = $this->actingAs($user)->get(route('tasks.show', [$state, 'status' => 'failed']));
        $response->assertOk();
        $this->assertSame(1, $response->viewData('runs')->total());
    }

    public function test_run_detail_shows_output_and_exit_code(): void
    {
        $this->emptySchedule()->exec('echo a')->hourly()->name('Hourly');
        app(SyncTaskStates::class)->handle();
        $state = TaskState::query()->sole();
        $run = TaskRun::query()->create([
            'task_key' => $state->task_key, 'trigger' => RunTrigger::Scheduled, 'status' => RunStatus::Failed, 'exit_code' => 7,
            'output' => 'Connection refused <script>', 'occurred_at' => now(), 'started_at' => now(), 'finished_at' => now(), 'duration_ms' => 100,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('runs.show', $run))
            ->assertOk()
            ->assertSee('Connection refused &lt;script&gt;', false)
            ->assertSee('7');
    }

    public function test_a_removed_task_still_shows_its_history_but_cannot_be_run(): void
    {
        $this->emptySchedule()->exec('echo a')->hourly()->name('Retired');
        app(SyncTaskStates::class)->handle();
        $state = TaskState::query()->sole();
        $this->emptySchedule();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('tasks.show', $state))
            ->assertOk()
            ->assertSee('no longer in the schedule')
            ->assertDontSee('Run now');
    }

    public function test_unknown_pages_render_the_themed_not_found_page(): void
    {
        $this->get('/nope')
            ->assertNotFound()
            ->assertSee('That page does not exist.')
            ->assertSee('Abdallah Elhasany | عبدالله الحسني', false);
    }

    public function test_the_stylesheet_is_built_and_the_cdn_is_not_used(): void
    {
        $this->assertFileExists(public_path('css/app.css'));
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringContainsString('css/app.css', $html);
        $this->assertStringNotContainsString('cdn.tailwindcss.com', $html);
    }
}
