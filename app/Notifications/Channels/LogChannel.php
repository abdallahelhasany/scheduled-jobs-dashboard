<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class LogChannel
{
    public function send(mixed $notifiable, Notification $notification): void
    {
        $line = method_exists($notification, 'toLog') ? $notification->toLog($notifiable) : null;

        if ($line !== null) {
            Log::channel(config('jobs-dashboard.notify.log_channel'))->error($line['message'], $line['context']);
        }
    }
}
