@extends('layouts.bare')

@section('title', 'Sign in')

@section('content')
    <section class="card auth-card">
        <h1>Sign in</h1>
        <p class="meta">Demo accounts after seeding: admin@example.test (can run tasks) and viewer@example.test (read only). Password: password.</p>
        <form method="post" action="{{ route('login.store') }}" class="stack">
            @csrf
            <label>Email
                <input type="email" name="email" value="{{ old('email') }}" required autofocus>
            </label>
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
            <label>Password
                <input type="password" name="password" required>
            </label>
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
            <button class="btn btn-primary" type="submit">Sign in</button>
        </form>
    </section>
@endsection
