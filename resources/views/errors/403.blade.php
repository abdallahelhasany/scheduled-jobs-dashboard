@extends('layouts.bare')

@section('title', 'Forbidden')

@section('content')
    <section class="card empty error-card">
        <p class="error-code">403</p>
        <h1>Forbidden</h1>
        <p class="meta">You do not have access to this page.</p>
        <a class="btn btn-primary" href="{{ url('/') }}">Back to the dashboard</a>
    </section>
@endsection
