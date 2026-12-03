<?php

namespace App\Http\Controllers;

use App\Enums\RunStatus;
use App\Models\MissedRun;
use App\Models\TaskRun;
use App\Models\TaskState;
use App\Services\TaskOverviewBuilder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function show(Request $request, TaskState $taskState, TaskOverviewBuilder $overview): View
    {
        $this->authorize('view', $taskState);

        $status = RunStatus::tryFrom((string) $request->query('status'));

        $runs = TaskRun::query()
            ->where('task_key', $taskState->task_key)
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->with('user:id,name')
            ->latestFirst()
            ->paginate(15)
            ->withQueryString();

        return view('tasks.show', [
            'state' => $taskState,
            'row' => $overview->detail($taskState),
            'chartRuns' => $overview->recentRuns($taskState->task_key, 40),
            'runs' => $runs,
            'status' => $status,
            'missedHistory' => MissedRun::query()->where('task_key', $taskState->task_key)->latest('due_at')->limit(5)->get(),
        ]);
    }
}
