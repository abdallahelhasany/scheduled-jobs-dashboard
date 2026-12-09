# Scheduled Jobs Dashboard

A dashboard over the Laravel scheduler. It reads the tasks the scheduler actually has (the `Schedule` object, no hardcoded list) and shows, for each one: the cron expression in plain words, next due time, last run, duration, status and a failure streak. Every run is recorded with its exit code, captured output and duration. Runs can be started from the UI ("Run now", "Re-run") as queued jobs, and tasks the scheduler failed to fire are flagged as missed.

Laravel 13, PHP 8.3, SQLite for the demo (migrations are MySQL compatible), hand-written built stylesheet in `public/css/app.css` (no CDN, no Node step).

## Run it

```bash
composer setup                 # install, .env, key, sqlite file, migrate and seed demo data
php artisan serve              # http://localhost:8000
php artisan queue:work         # executes "Run now" and "Re-run" jobs
php artisan schedule:work      # fires the schedule and records every run (or cron: * * * * * php artisan schedule:run)
```

Demo accounts (password `password`): `admin@example.test` can run and re-run tasks, `viewer@example.test` is read only.

The seeded data gives the dashboard a failing task (`Sync partner feed`, streak 3) and a missed one (`Rotate export files`). The sample feed command fails while `DEMO_FEED_FAILS=true`; set it to `false` and use "Run now" to watch the streak reset.

## How it works

| Piece | Where |
|---|---|
| Reads the live schedule, derives a stable key per task | `App\Services\ScheduleInspector` |
| Plain-words cron | `App\Support\CronDescriber` (numeric or named months, named weekdays, weekday and day ranges; unknown shapes are shown raw, never guessed) |
| Records scheduler runs (exit code, output, duration) | `App\Listeners\RecordScheduledTaskRuns` on `ScheduledTaskStarting/Finished/Failed` |
| Run now and re-run, executed by a queued job | `App\Actions\QueueTaskRun`, `App\Jobs\RunScheduledTaskJob`, `App\Actions\ExecuteTaskRun` |
| Single writer of run rows and task summary | `App\Services\RunRecorder`, `App\Services\TaskStateRefresher` |
| Missed-run detection | `App\Services\MissedRunDetector`, `jobs:watch` (every minute) |
| Failure and missed alerts (mail and log) | `App\Services\FailureNotifier`, `App\Notifications\*` |
| Retention | `jobs:prune-history` (daily), `config/jobs-dashboard.php` |
| Authorization | `TaskStatePolicy`, `TaskRunPolicy` (only admins run or re-run) |

Behaviour worth knowing:

- **Failure streak** is derived from history (failed runs since the last success), so it stays right when runs finish out of order or old runs are pruned.
- **Missed run**: the most recent due time is older than `JOBS_MISSED_GRACE` seconds (default 120) and no run triggered by the scheduler exists at or after it. Manual runs do not hide a missed scheduler run. Tasks first seen after the due time are not flagged. Each missed slot is stored once (unique on task and due time) and alerted once.
- **Run now / re-run** create a `queued` record and return immediately. The worker claims it with a conditional update, so a duplicate job delivery executes the task once. A crashed job marks the run failed. `jobs:watch` closes runs stuck in queued or running after `JOBS_STALE_AFTER` seconds.
- **Alerts**: one notification when a failure streak reaches `JOBS_NOTIFY_AFTER_FAILURES` (default 1), sent to `JOBS_NOTIFY_EMAIL` by mail and to the log channel in `JOBS_NOTIFY_LOG_CHANNEL`. Choose channels with `JOBS_NOTIFY_CHANNELS=mail,log`.
- **Output** is cut at `JOBS_OUTPUT_LIMIT` bytes (default 64 KB). Manual runs time out after `JOBS_PROCESS_TIMEOUT` seconds.

## Adding your own tasks

Register tasks in `App\Console\TaskSchedule`. It is attached to the scheduler from `AppServiceProvider`, because Laravel's `withSchedule()` hook only runs for artisan and the dashboard must see the same schedule from web requests. Name closure tasks with `->name()`; unnamed closures all show as "Callback". Tasks that leave the schedule are kept (marked inactive) with their history.

## Limits

- Tasks started with `runInBackground()` cannot have their result captured by the scheduler; they are recorded as started.
- The scheduler redirects output of the last statement of a compound shell command only. Wrap compound commands in parentheses to capture everything.
- Time zones: everything is stored and shown in the application time zone (UTC by default).

## Tests

```bash
php artisan test
```

82 tests cover run recording (exit code, output, duration, callbacks, exceptions), streak reset, queued-not-inline, duplicate job delivery, re-run, permissions, missed-run detection, notifications, retention, plain-words cron and the pages.
