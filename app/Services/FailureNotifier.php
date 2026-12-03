<?php

namespace App\Services;

use App\Models\TaskRun;
use App\Models\TaskState;
use App\Notifications\MissedRunNotification;
use App\Notifications\TaskFailedNotification;
use App\Support\MissedSlot;
use Illuminate\Support\Facades\Notification;

/**
 * Sends failure and missed-run alerts over the channels set in config
 * (mail and/or log). Notification failures never break run recording.
 */
class FailureNotifier
{
    public function failed(TaskRun $run, TaskState $state): void
    {
        $this->send(new TaskFailedNotification($run, $state));
    }

    public function missed(MissedSlot $slot): void
    {
        $this->send(new MissedRunNotification($slot));
    }

    private function send(object $notification): void
    {
        try {
            Notification::route('mail', config('jobs-dashboard.notify.mail_to'))->notify($notification);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
