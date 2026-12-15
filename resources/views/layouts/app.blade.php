<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-url" content="{{ url('/') }}">
    <meta name="theme-color" content="#0b6b63">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}">
    <title>@yield('title', 'PASIJODA')</title>
    {{-- ?v= is the file's change time, so phones fetch a new file after an update (the service worker keeps old URLs) --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    {{-- Driver screen night mode: automatic 6 pm - 6 am unless the driver chose in the last 12 hours (same rule as PS.nightChoice). Runs before paint. --}}
    @if (request()->routeIs('driver'))
        <script>try { var c = JSON.parse(localStorage.getItem('ps_night_choice') || 'null'), h = new Date().getHours(); if ((c && Date.now() - c.t < 432e5) ? c.on : (h >= 18 || h < 6)) document.documentElement.classList.add('night'); } catch (e) {}</script>
    @endif
    @stack('head')
</head>
<body>
@php
    $user = auth()->user();
    $inAdmin = $user && $user->isAdmin() && request()->routeIs('admin.*');
    $myPage = $user ? ($user->isAdmin() ? route('admin.dashboard') : ($user->isDriver() ? route('driver') : route('passenger'))) : null;
@endphp
@if ($inAdmin)
    <input type="checkbox" id="navtoggle" aria-hidden="true" tabindex="-1">
@endif
<header class="top">
    @if ($inAdmin)
        <label for="navtoggle" class="navbtn" aria-label="Admin menu">@include('partials.icon', ['ic' => 'menu'])</label>
    @endif
    <a class="brand" href="{{ route('home') }}">@include('partials.icon', ['ic' => 'bus', 'sz' => 30]) PASIJODA</a>
    @guest
        @unless (request()->routeIs('login', 'register'))
            <a class="hlink" href="{{ route('login') }}">{{ __('Log in') }}</a>
        @endunless
    @endguest
    <details class="menu">
        <summary aria-label="Account and links">@include('partials.icon', ['ic' => 'user'])</summary>
        <div class="panel">
            @auth
                <a href="{{ $myPage }}">{{ $user->isAdmin() ? 'Admin' : ($user->isDriver() ? 'Driver screen' : 'Map') }}</a>
            @else
                <a href="{{ route('passenger') }}">{{ __('Map (guest)') }}</a>
            @endauth
            <a href="{{ route('sus') }}">{{ __('Usability survey') }}</a>
            @if (app()->getLocale() === 'fil')
                <a href="{{ route('lang', 'en') }}" lang="en">English</a>
            @else
                <a href="{{ route('lang', 'fil') }}" lang="fil">Tagalog</a>
            @endif
            @auth
                {{-- 12102026 start pat Account --}}
                <a href="{{ route('account') }}">My account ({{ $user->name }})</a>
                {{-- 12102026 end pat --}}
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="linkbtn" type="submit">Log out</button></form>
            @endauth
        </div>
    </details>
</header>

@if ($inAdmin)
    <div class="shell">
        <aside class="side">@include('admin._nav')</aside>
        <main class="shellmain">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
@else
    <main class="container @yield('main_class')">
        @include('partials.flash')
        @yield('content')
    </main>
@endif

@if (app()->getLocale() === 'fil' && is_file(lang_path('fil.json')))
    <script>window.PS_LANG = {!! json_encode(json_decode(file_get_contents(lang_path('fil.json')), true) ?: new stdClass, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!};</script>
@endif
<script src="{{ asset('js/common.js') }}?v={{ filemtime(public_path('js/common.js')) }}"></script>
@stack('scripts')
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () { navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(function () {}); });
    }
</script>
</body>
</html>
