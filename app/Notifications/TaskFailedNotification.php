<?php

namespace App\Notifications;

use App\Models\TaskRun;
use App\Models\TaskState;
use App\Notifications\Channels\LogChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class TaskFailedNotification extends Notification
{
    public function __construct(public readonly TaskRun $run, public readonly TaskState $state) {}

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
            ->subject("Scheduled task failed: {$this->state->name}")
            ->line("{$this->state->name} exited with code {$this->run->exit_code}.")
            ->line("Failure streak: {$this->state->failure_streak}. Duration: {$this->run->durationLabel()}.")
            ->line(Str::limit(trim((string) $this->run->output), 400))
            ->action('Open the run', route('runs.show', $this->run));
    }

    /**
     * @return array{message: string, context: array<string, mixed>}
     */
    public function toLog(object $notifiable): array
    {
        return [
            'message' => "Scheduled task failed: {$this->state->name}",
            'context' => [
                'task_key' => $this->state->task_key,
                'run_id' => $this->run->id,
                'exit_code' => $this->run->exit_code,
                'failure_streak' => $this->state->failure_streak,
            ],
        ];
    }
}
