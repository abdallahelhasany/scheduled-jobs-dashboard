<?php

return [

    // Run history older than this many days is removed by jobs:prune-history.
    'retention_days' => (int) env('JOBS_RETENTION_DAYS', 30),

    // Newest runs kept per task, whatever their age.
    'max_runs_per_task' => (int) env('JOBS_MAX_RUNS_PER_TASK', 500),

    // Captured output is cut at this many bytes per run.
    'output_limit_bytes' => (int) env('JOBS_OUTPUT_LIMIT', 65536),

    // Seconds a manual or re-run command may run before it is killed.
    'process_timeout' => (int) env('JOBS_PROCESS_TIMEOUT', 300),

    // A due slot counts as missed only after this many seconds without a scheduled run.
    'missed_grace_seconds' => (int) env('JOBS_MISSED_GRACE', 120),

    // Runs still queued or running after this many seconds are marked failed by jobs:watch.
    'stale_after_seconds' => (int) env('JOBS_STALE_AFTER', 900),

    'notify' => [
        // Recipient of failure and missed-run mails. Empty disables the mail channel.
        'mail_to' => env('JOBS_NOTIFY_EMAIL', 'ops@example.test'),
        // Any of: mail, log.
        'channels' => array_filter(explode(',', (string) env('JOBS_NOTIFY_CHANNELS', 'mail,log'))),
        'log_channel' => env('JOBS_NOTIFY_LOG_CHANNEL'),
        // Notify once when a failure streak reaches this length.
        'failure_threshold' => (int) env('JOBS_NOTIFY_AFTER_FAILURES', 1),
    ],

    // Switches for the demo commands registered in the sample schedule.
    'demo' => [
        'feed_fails' => (bool) env('DEMO_FEED_FAILS', true),
    ],

];
