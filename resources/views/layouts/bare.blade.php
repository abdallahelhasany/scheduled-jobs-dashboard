<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Scheduled Jobs') | Abdallah Elhasany</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @yield('head')
</head>
<body>
    <header class="site-header">
        <div class="container header-row">
            <a class="wordmark" href="{{ url('/') }}">Abdallah Elhasany</a>
            <span class="product">Scheduled Jobs</span>
            @yield('nav')
        </div>
    </header>
    <main class="container page">
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="container">Abdallah Elhasany | عبدالله الحسني</div>
    </footer>
</body>
</html>
