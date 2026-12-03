@extends('layouts.bare')

@section('title', 'Be right back')

@section('content')
    <section class="card empty error-card">
        <p class="error-code">503</p>
        <h1>Be right back</h1>
        <p class="meta">The service is down for maintenance. Back shortly.</p>
        <a class="btn btn-primary" href="{{ url('/') }}">Back to the dashboard</a>
    </section>
@endsection
