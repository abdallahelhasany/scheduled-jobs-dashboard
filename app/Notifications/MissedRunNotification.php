<?php

namespace App\Notifications;

use App\Notifications\Channels\LogChannel;
use App\Support\MissedSlot;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MissedRunNotification extends Notification
{
    public function __construct(public readonly MissedSlot $slot) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return array_values(array_filter(array_map(
            fn (string $channel) => match (trim($channel)) {
                'mail' => $notifiable->routes['mail'] ?? null ? 'mail' : null,
                'log' => LogChannel::class,
                default => null,
            },
            config('jobs-dashboard.notify.channels'),
        )));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Scheduled task missed: {$this->slot->name}")
            ->line("{$this->slot->name} was due at {$this->slot->dueAt->toDateTimeString()} UTC and no run was recorded.")
            ->line('Check that the scheduler (schedule:run every minute, or schedule:work) is running.')
            ->action('Open the dashboard', route('dashboard'));
    }

    /**
     * @return array{message: string, context: array<string, mixed>}
     */
    public function toLog(object $notifiable): array
    {
        return [
            'message' => "Scheduled task missed: {$this->slot->name}",
            'context' => ['task_key' => $this->slot->taskKey, 'due_at' => $this->slot->dueAt->toIso8601String()],
        ];
    }
}
