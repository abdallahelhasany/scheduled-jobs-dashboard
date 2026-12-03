@extends('layouts.bare')

@section('title', 'Server error')

@section('content')
    <section class="card empty error-card">
        <p class="error-code">500</p>
        <h1>Server error</h1>
        <p class="meta">Something went wrong on our side. The error was logged.</p>
        <a class="btn btn-primary" href="{{ url('/') }}">Back to the dashboard</a>
    </section>
@endsection
