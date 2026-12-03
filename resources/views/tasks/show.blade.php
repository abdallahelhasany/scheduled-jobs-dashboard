@extends('layouts.app')

@section('title', $state->name)

@section('content')
    <p class="meta"><a href="{{ route('dashboard') }}">Scheduled tasks</a> / {{ $state->name }}</p>

    <div class="page-head">
        <div>
            <h1>{{ $state->name }}</h1>
            @if ($state->command)<p class="meta mono">{{ $state->command }}</p>@endif
        </div>
        @can('run', $state)
            @if ($row)
                <form method="post" action="{{ route('tasks.run', $state) }}" class="inline-form">
                    @csrf
                    <input type="text" name="note" maxlength="200" placeholder="Reason (optional)" aria-label="Reason for running now">
                    <button class="btn btn-primary" type="submit">Run now</button>
                </form>
            @endif
        @endcan
    </div>

    @include('partials-flash')

    @if (! $row)
        <div class="flash flash-warn">This task is no longer in the schedule. Its history is kept, but it cannot be run from here.</div>
    @endif

    @if ($row && $row['missed'])
        <div class="flash flash-warn">Missed run: this task was due {{ $row['missed']->dueAt->toDateTimeString() }} UTC and the scheduler recorded no run. Check that schedule:run or schedule:work is running.</div>
    @endif

    <section class="stats">
        <div class="card stat"><span class="meta">Schedule</span><strong class="small">{{ $row['schedule_text'] ?? $state->expression }}</strong><span class="meta mono">{{ $state->expression }}</span></div>
        <div class="card stat"><span class="meta">Next due</span><strong class="small">{{ $row ? $row['next_due']->diffForHumans() : '-' }}</strong><span class="meta">{{ $row ? $row['next_due']->format('M j, H:i') : '' }} UTC</span></div>
        <div class="card stat"><span class="meta">Last run</span><strong class="small">{{ $state->last_run_at?->diffForHumans() ?? 'Never' }}</strong><span class="meta">{{ \App\Support\Format::duration($state->last_duration_ms) }}</span></div>
        <div class="card stat"><span class="meta">Status</span>
            <strong class="small">@if ($state->lastStatus())<x-status-badge :tone="$state->lastStatus()->tone()">{{ $state->lastStatus()->label() }}</x-status-badge>@else No runs @endif</strong></div>
        <div class="card stat"><span class="meta">Failure streak</span><strong @class(['text-danger' => $state->failure_streak > 0])>{{ $state->failure_streak }}</strong></div>
    </section>

    <section class="card padded">
        <h2>Recent durations</h2>
        <x-duration-chart :runs="$chartRuns" :width="720" :height="96" :axis="true" />
    </section>

    @if ($missedHistory->isNotEmpty())
        <section class="card padded">
            <h2>Missed slots</h2>
            <ul class="plain">
                @foreach ($missedHistory as $missed)
                    <li>Due {{ $missed->due_at->format('M j, H:i') }} UTC, detected {{ $missed->detected_at->diffForHumans() }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card table-card">
        <div class="card-head">
            <h2>Run history</h2>
            <nav class="filters">
                <a href="{{ route('tasks.show', $state) }}" @class(['active' => ! $status])>All</a>
                @foreach (\App\Enums\RunStatus::cases() as $case)
                    <a href="{{ route('tasks.show', [$state, 'status' => $case->value]) }}" @class(['active' => $status === $case])>{{ $case->label() }}</a>
                @endforeach
            </nav>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Run</th><th>When</th><th>Trigger</th><th>Status</th><th class="num">Exit</th><th class="num">Duration</th><th></th></tr>
                </thead>
                <tbody>
                @forelse ($runs as $run)
                    <tr>
                        <td><a href="{{ route('runs.show', $run) }}">#{{ $run->id }}</a></td>
                        <td>{{ $run->occurred_at->format('M j, H:i:s') }}<div class="meta">{{ $run->occurred_at->diffForHumans() }}</div></td>
                        <td>{{ $run->trigger->label() }}@if ($run->user)<div class="meta">{{ $run->user->name }}</div>@endif</td>
                        <td><x-status-badge :tone="$run->status->tone()">{{ $run->status->label() }}</x-status-badge></td>
                        <td class="num">{{ $run->exit_code ?? '-' }}</td>
                        <td class="num">{{ $run->durationLabel() }}</td>
                        <td class="actions">
                            @can('rerun', $run)
                                <form method="post" action="{{ route('runs.rerun', $run) }}">@csrf<button class="btn btn-secondary" type="submit">Re-run</button></form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No runs{{ $status ? ' with status '.$status->value : '' }} yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pager">{{ $runs->links('pagination.simple') }}</div>
    </section>
@endsection
