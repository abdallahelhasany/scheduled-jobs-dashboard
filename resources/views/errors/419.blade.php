@extends('layouts.bare')

@section('title', 'Session expired')

@section('content')
    <section class="card empty error-card">
        <p class="error-code">419</p>
        <h1>Session expired</h1>
        <p class="meta">Your session expired. Reload the page and try again.</p>
        <a class="btn btn-primary" href="{{ url('/') }}">Back to the dashboard</a>
    </section>
@endsection
