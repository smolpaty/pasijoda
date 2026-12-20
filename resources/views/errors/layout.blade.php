{{-- Error pages. Standalone (no session, no login check), so they also work when the app itself is failing. --}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <title>@yield('title') · PASIJODA</title>
    <link rel="preload" href="{{ asset('fonts/figtree-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    @include('partials.night')
</head>
<body>
<header class="top">
    <a class="brand" href="{{ url('/') }}">@include('partials.icon', ['ic' => 'bus', 'sz' => 30]) PASIJODA</a>
</header>
<main class="container app">
    <div class="card narrow center errpage">
        <div class="errcode">@yield('code')</div>
        <h2>@yield('title')</h2>
        <p class="muted">@yield('message')</p>
        @hasSection('action')
            @yield('action')
        @else
            <a class="btn big" href="{{ url('/') }}">Back to start</a>
        @endif
    </div>
</main>
</body>
</html>
