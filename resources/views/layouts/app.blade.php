<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-url" content="{{ url('/') }}">
    {{-- browser bar colour follows PASIJODA's own night mode (set by the night script and PS.applyNight), not the phone's dark mode --}}
    <meta name="theme-color" content="#ffffff">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/icon-192.png') }}">
    <title>@yield('title', 'PASIJODA')</title>
    {{-- ?v= is the file's change time, so phones fetch a new file after an update (the service worker keeps old URLs) --}}
    <link rel="preload" href="{{ asset('fonts/figtree-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    {{-- Night mode (redesign 19122026: commuter, driver and start screens, not admin): automatic 6 pm - 6 am unless
         this phone chose in the last 12 hours (same rule as PS.nightChoice). Runs before paint. --}}
    @unless (request()->routeIs('admin.*'))
        <script>try { var c = JSON.parse(localStorage.getItem('ps_night_choice') || 'null'), h = new Date().getHours(); if ((c && Date.now() - c.t < 432e5) ? c.on : (h >= 18 || h < 6)) { document.documentElement.classList.add('night'); document.querySelector('meta[name=theme-color]').content = '#141d1c'; } } catch (e) {}</script>
    @endunless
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
    <details class="menu">
        <summary aria-label="Account and links">@include('partials.icon', ['ic' => 'user'])</summary>
        <div class="panel">
            @auth
                <a href="{{ $myPage }}">{{ $user->isAdmin() ? 'Admin' : ($user->isDriver() ? 'Driver screen' : 'Map') }}</a>
            @else
                {{-- 19122026 ai: Log in lives in this menu on every page (it was a header link on some pages only) --}}
                @unless (request()->routeIs('login'))
                    <a href="{{ route('login') }}">{{ __('Log in') }}</a>
                @endunless
                <a href="{{ route('passenger') }}">{{ __('Map (guest)') }}</a>
            @endauth
            <a href="{{ route('sus') }}">{{ __('Usability survey') }}</a>
            @unless ($inAdmin)
                <button id="btn-theme" class="linkbtn" type="button">{{ __('Dark / light screen') }}</button>
            @endunless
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
            <h1 class="sr">@yield('title', 'PASIJODA') · Admin</h1>
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
@else
    <main class="container @yield('main_class')">
        @hasSection('h1')
        @else
            <h1 class="sr">@yield('title', 'PASIJODA')</h1>
        @endif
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
