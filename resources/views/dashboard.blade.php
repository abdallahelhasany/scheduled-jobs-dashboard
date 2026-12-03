@extends('layouts.app')

@section('title', 'Scheduled tasks')

@if ($stats['active'] > 0)
    @section('head')
        <meta http-equiv="refresh" content="5">
    @endsection
@endif

@section('content')
    <div class="page-head">
        <div>
            <h1>Scheduled tasks</h1>
            <p class="meta">Read live from the application's scheduler. Times are {{ config('app.timezone') }}.@if ($stats['active'] > 0) This page refreshes while runs are in progress.@endif</p>
        </div>
    </div>

    @include('partials-flash')

    <section class="stats">
        <div class="card stat"><span class="meta">Tasks</span><strong>{{ $stats['tasks'] }}</strong></div>
        <div class="card stat"><span class="meta">Failing now</span><strong @class(['text-danger' => $stats['failing'] > 0])>{{ $stats['failing'] }}</strong></div>
        <div class="card stat"><span class="meta">Missed runs</span><strong @class(['text-warn' => $stats['missed'] > 0])>{{ $stats['missed'] }}</strong></div>
        <div class="card stat"><span class="meta">Queued or running</span><strong>{{ $stats['active'] }}</strong></div>
        <div class="card stat"><span class="meta">Runs, last 24 hours</span><strong>{{ $stats['runs_24h'] }}</strong><span class="meta">{{ $stats['failed_24h'] }} failed</span></div>
    </section>

    <section class="card table-card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Schedule</th>
                        <th>Next due</th>
                        <th>Last run</th>
                        <th class="num">Duration</th>
                        <th>Status</th>
                        <th class="num">Streak</th>
                        <th>Recent runs</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($rows as $row)
                    @php($state = $row['state'])
                    <tr @class(['row-missed' => $row['missed'], 'row-failing' => $state->failure_streak > 0])>
                        <td>
                            <a class="task-name" href="{{ route('tasks.show', $state) }}">{{ $state->name }}</a>
                            @if ($state->command && $state->command !== $state->name)
                                <div class="meta mono">{{ $state->command }}</div>
                            @endif
                        </td>
                        <td>{{ $row['schedule_text'] }}<div class="meta mono">{{ $state->expression }}</div></td>
                        <td><span title="{{ $row['next_due']->toDateTimeString() }} UTC">{{ $row['next_due']->diffForHumans() }}</span><div class="meta">{{ $row['next_due']->format('M j, H:i') }}</div></td>
                        <td>
                            @if ($state->last_run_at)
                                <span title="{{ $state->last_run_at->toDateTimeString() }} UTC">{{ $state->last_run_at->diffForHumans() }}</span>
                                <div class="meta">{{ $state->last_run_at->format('M j, H:i') }}</div>
                            @else
                                <span class="meta">Never run</span>
                            @endif
                        </td>
                        <td class="num">{{ \App\Support\Format::duration($state->last_duration_ms) }}</td>
                        <td>
                            @if ($state->lastStatus())
                                <x-status-badge :tone="$state->lastStatus()->tone()">{{ $state->lastStatus()->label() }}</x-status-badge>
                            @else
                                <x-status-badge>No runs</x-status-badge>
                            @endif
                            @if ($row['missed'])
                                <x-status-badge tone="warn" title="Due {{ $row['missed']->dueAt->toDateTimeString() }} UTC, no scheduled run recorded">Missed run</x-status-badge>
                            @endif
                        </td>
                        <td class="num"><span @class(['text-danger' => $state->failure_streak > 0])>{{ $state->failure_streak }}</span></td>
                        <td><x-duration-chart :runs="$row['recent']" :width="150" :height="32" /></td>
                        <td class="actions">
                            @can('run', $state)
                                <form method="post" action="{{ route('tasks.run', $state) }}">@csrf<button class="btn btn-secondary" type="submit">Run now</button></form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">The scheduler has no tasks registered.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
