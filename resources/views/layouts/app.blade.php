@extends('layouts.bare')

@section('nav')
    <nav class="nav">
        <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard', 'tasks.*', 'runs.*')])>Tasks</a>
    </nav>
    @auth
        <div class="user">
            <span class="meta">{{ auth()->user()->name }} ({{ auth()->user()->isAdmin() ? 'admin' : 'viewer' }})</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-quiet" type="submit">Sign out</button></form>
        </div>
    @endauth
@endsection
