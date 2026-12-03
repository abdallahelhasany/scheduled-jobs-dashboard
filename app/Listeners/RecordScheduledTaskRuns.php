<?php

namespace App\Listeners;

use App\Models\TaskRun;
use App\Services\RunRecorder;
use App\Services\ScheduleInspector;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\File;
use SplObjectStorage;
use Throwable;

/**
 * Records every run the scheduler itself starts (schedule:run / schedule:work):
 * exit code, captured output and duration. Recording problems never stop the task.
 */
class RecordScheduledTaskRuns
{
    /** @var SplObjectStorage<Event, array{run: TaskRun, file: ?string, level: ?int}> */
    private SplObjectStorage $active;

    public function __construct(
        private readonly ScheduleInspector $inspector,
        private readonly RunRecorder $recorder,
    ) {
        $this->active = new SplObjectStorage;
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            ScheduledTaskStarting::class => 'starting',
            ScheduledTaskFinished::class => 'finished',
            ScheduledTaskFailed::class => 'failed',
        ];
    }

    public function starting(ScheduledTaskStarting $event): void
    {
        try {
            $definition = $this->inspector->forEvent($event->task);

            if ($definition === null) {
                return;
            }

            $run = $this->recorder->startScheduled($definition);
            $file = null;
            $level = null;

            if ($event->task instanceof CallbackEvent) {
                ob_start();
                $level = ob_get_level();
            } elseif (in_array($event->task->output, ['/dev/null', 'NUL'], true)) {
                File::ensureDirectoryExists(storage_path('app/scheduler'));
                $file = storage_path('app/scheduler/run-'.$run->id.'.log');
                $event->task->sendOutputTo($file);
            }

            $this->active[$event->task] = ['run' => $run, 'file' => $file, 'level' => $level];
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function finished(ScheduledTaskFinished $event): void
    {
        $this->complete($event->task, (int) $event->task->exitCode, (int) round($event->runtime * 1000), null);
    }

    public function failed(ScheduledTaskFailed $event): void
    {
        $exitCode = (int) $event->task->exitCode !== 0 ? (int) $event->task->exitCode : 1;

        $this->complete($event->task, $exitCode, (int) round($event->runtime * 1000), $event->exception->getMessage());
    }

    private function complete(Event $task, int $exitCode, int $durationMs, ?string $error): void
    {
        if (! isset($this->active[$task])) {
            return;
        }

        $entry = $this->active[$task];
        unset($this->active[$task]);

        try {
            $output = '';

            if ($entry['level'] !== null) {
                while (ob_get_level() >= $entry['level']) {
                    $output = ob_get_clean().$output;
                }
            }

            if ($entry['file'] !== null && File::exists($entry['file'])) {
                $output = (string) File::get($entry['file']);
                File::delete($entry['file']);
            }

            if ($task->runInBackground) {
                $output = trim($output."\nStarted in background; exit code and output are not captured.");
                $exitCode = 0;
            }

            if ($error !== null) {
                $output = trim($output."\n".$error);
            }

            $this->recorder->finish($entry['run'], $exitCode, $output, $durationMs);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
