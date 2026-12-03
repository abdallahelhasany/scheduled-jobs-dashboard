@extends('layouts.bare')

@section('title', 'Too many requests')

@section('content')
    <section class="card empty error-card">
        <p class="error-code">429</p>
        <h1>Too many requests</h1>
        <p class="meta">Too many requests. Wait a moment and try again.</p>
        <a class="btn btn-primary" href="{{ url('/') }}">Back to the dashboard</a>
    </section>
@endsection
