@extends('layouts.app')

@section('title', 'Run #'.$run->id)

@if (! $run->status->isFinished())
    @section('head')
        <meta http-equiv="refresh" content="3">
    @endsection
@endif

@section('content')
    <p class="meta"><a href="{{ route('dashboard') }}">Scheduled tasks</a> / <a href="{{ route('tasks.show', $run->task_key) }}">{{ $run->state?->name ?? 'Task' }}</a> / Run #{{ $run->id }}</p>

    <div class="page-head">
        <div>
            <h1>Run #{{ $run->id }} <x-status-badge :tone="$run->status->tone()">{{ $run->status->label() }}</x-status-badge></h1>
            @if (! $run->status->isFinished())<p class="meta">Waiting for the queue worker. This page refreshes until the run finishes.</p>@endif
        </div>
        @can('rerun', $run)
            <form method="post" action="{{ route('runs.rerun', $run) }}" class="inline-form">
                @csrf
                <input type="text" name="note" maxlength="200" placeholder="Reason (optional)" aria-label="Reason for re-running">
                <button class="btn btn-primary" type="submit">Re-run</button>
            </form>
        @endcan
    </div>

    @include('partials-flash')

    <section class="stats">
        <div class="card stat"><span class="meta">Trigger</span><strong class="small">{{ $run->trigger->label() }}</strong><span class="meta">{{ $run->user?->name }}</span></div>
        <div class="card stat"><span class="meta">Exit code</span><strong @class(['text-danger' => $run->exit_code])>{{ $run->exit_code ?? '-' }}</strong></div>
        <div class="card stat"><span class="meta">Duration</span><strong class="small">{{ $run->durationLabel() }}</strong></div>
        <div class="card stat"><span class="meta">Started</span><strong class="small">{{ $run->started_at?->format('M j, H:i:s') ?? 'Not yet' }}</strong><span class="meta">UTC</span></div>
        <div class="card stat"><span class="meta">Finished</span><strong class="small">{{ $run->finished_at?->format('M j, H:i:s') ?? '-' }}</strong><span class="meta">UTC</span></div>
    </section>

    @if ($run->rerunOf)
        <p class="meta">Re-run of <a href="{{ route('runs.show', $run->rerunOf) }}">run #{{ $run->rerunOf->id }}</a>.</p>
    @endif
    @if ($run->note)
        <p class="meta">Reason: {{ $run->note }}</p>
    @endif

    <section class="card padded">
        <h2>Output</h2>
        @if (filled($run->output))
            <pre class="output">{{ $run->output }}</pre>
            @if ($run->output_truncated)<p class="meta">Output was cut at {{ number_format(config('jobs-dashboard.output_limit_bytes')) }} bytes.</p>@endif
        @else
            <p class="meta">{{ $run->status->isFinished() ? 'The task printed nothing.' : 'No output yet.' }}</p>
        @endif
    </section>

    @if ($reruns->isNotEmpty())
        <section class="card padded">
            <h2>Re-runs of this run</h2>
            <ul class="plain">
                @foreach ($reruns as $rerun)
                    <li><a href="{{ route('runs.show', $rerun) }}">#{{ $rerun->id }}</a> {{ $rerun->status->label() }}, {{ $rerun->occurred_at->diffForHumans() }}</li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
