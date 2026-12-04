@extends('layouts.app')

@section('content')
    <div class="hero">
        <h1>PASIJODA Pickup Stop System</h1>
        <p class="muted">Dasmariñas Bayan–Paliparan route. Passengers indicate that they are waiting, and drivers see where passengers are waiting.</p>
    </div>

    <div class="choices">
        <div class="card">
            <h3>I am a passenger</h3>
            <p>Mark that you are waiting and see how far an approaching jeepney is. No account is needed.</p>
            <a class="btn" href="{{ route('passenger') }}">Continue as guest</a>
            @guest
                <p class="muted" style="margin-bottom:0">Or <a href="{{ route('login') }}">log in</a> / <a href="{{ route('register') }}">register</a> to keep your account.</p>
            @endguest
        </div>

        <div class="card">
            <h3>I am a jeepney driver</h3>
            <p>See waiting passengers and the stop or continue recommendation. Drivers must log in.</p>
            @auth
                @if (auth()->user()->isDriver())
                    <a class="btn green" href="{{ route('driver') }}">Open driver screen</a>
                @else
                    <a class="btn" href="{{ route('login') }}">Log in as driver</a>
                @endif
            @else
                <a class="btn green" href="{{ route('login') }}">Driver log in</a>
            @endauth
        </div>

        @auth
            @if (auth()->user()->isAdmin())
                <div class="card">
                    <h3>Administrator</h3>
                    <p>Route, jeepneys, drivers, stop logs and survey results.</p>
                    <a class="btn grey" href="{{ route('admin.dashboard') }}">Open admin</a>
                </div>
            @endif
        @endauth
    </div>
@endsection
