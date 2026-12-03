<?php

namespace App\Http\Controllers;

use App\Actions\QueueTaskRun;
use App\Exceptions\TaskNotScheduledException;
use App\Http\Requests\RerunTaskRequest;
use App\Http\Requests\RunTaskRequest;
use App\Models\TaskRun;
use App\Models\TaskState;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TaskRunController extends Controller
{
    public function show(TaskRun $taskRun): View
    {
        $this->authorize('view', $taskRun);

        return view('runs.show', [
            'run' => $taskRun->load(['state', 'user:id,name', 'rerunOf']),
            'reruns' => TaskRun::query()->where('rerun_of_id', $taskRun->id)->latestFirst()->get(),
        ]);
    }

    public function store(RunTaskRequest $request, TaskState $taskState, QueueTaskRun $queue): RedirectResponse
    {
        return $this->queued(fn () => $queue->handle($taskState, $request->user(), null, $request->validated('note')), "{$taskState->name} queued.");
    }

    public function rerun(RerunTaskRequest $request, TaskRun $taskRun, QueueTaskRun $queue): RedirectResponse
    {
        return $this->queued(
            fn () => $queue->handle($taskRun->state, $request->user(), $taskRun, $request->validated('note')),
            "Re-run of run #{$taskRun->id} queued.",
        );
    }

    private function queued(callable $queue, string $message): RedirectResponse
    {
        try {
            $run = $queue();
        } catch (TaskNotScheduledException $e) {
            return back()->withErrors(['run' => $e->getMessage()]);
        }

        return redirect()->route('runs.show', $run)->with('status', $message);
    }
}
