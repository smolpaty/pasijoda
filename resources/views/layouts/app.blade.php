<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-url" content="{{ url('/') }}">
    <meta name="theme-color" content="#1f3a5f">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}">
    <title>@yield('title', 'PASIJODA Pickup Stop System')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body>
<header class="top">
    <a class="brand" href="{{ route('home') }}">PASIJODA Pickup Stop System</a>
    <nav>
        @auth
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}">Admin</a>
            @elseif (auth()->user()->isDriver())
                <a href="{{ route('driver') }}">Driver</a>
            @else
                <a href="{{ route('passenger') }}">Passenger</a>
            @endif
            <a href="{{ route('sus') }}">Usability survey</a>
            {{-- 12102026 start pat Account --}}
            <a href="{{ route('account') }}">{{ auth()->user()->name }}</a>
            {{-- 12102026 end pat --}}
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="linkbtn" type="submit">Log out</button></form>
        @else
            {{-- 12102026 start pat Unified Auth --}}
            <a href="{{ route('login') }}">Log in / Register</a>
            {{-- 12102026 end pat --}}
            <a href="{{ route('sus') }}">Usability survey</a>
        @endauth
    </nav>
</header>

<main class="container @yield('main_class')">
    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="errors">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<script src="{{ asset('js/common.js') }}"></script>
@stack('scripts')
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () { navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(function () {}); });
    }
</script>
</body>
</html>
