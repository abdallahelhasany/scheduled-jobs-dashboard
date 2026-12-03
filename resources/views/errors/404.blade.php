@extends('layouts.bare')

@section('title', 'Not found')

@section('content')
    <section class="card empty error-card">
        <p class="error-code">404</p>
        <h1>Not found</h1>
        <p class="meta">That page does not exist.</p>
        <a class="btn btn-primary" href="{{ url('/') }}">Back to the dashboard</a>
    </section>
@endsection
