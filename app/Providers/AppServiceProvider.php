<?php

namespace App\Providers;

use App\Console\TaskSchedule;
use App\Listeners\RecordScheduledTaskRuns;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Policies\TaskRunPolicy;
use App\Policies\TaskStatePolicy;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(RecordScheduledTaskRuns::class);

        // Registered here instead of with ->withSchedule() because that hook only runs for
        // artisan; the dashboard reads the same Schedule from web requests.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule, $app) {
            static $registered;
            $registered ??= new \WeakMap;

            if (! isset($registered[$schedule])) {
                $registered[$schedule] = true;
                $app->call(new TaskSchedule, ['schedule' => $schedule]);
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::subscribe(RecordScheduledTaskRuns::class);

        Gate::policy(TaskState::class, TaskStatePolicy::class);
        Gate::policy(TaskRun::class, TaskRunPolicy::class);
    }
}
