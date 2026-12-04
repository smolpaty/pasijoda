@extends('layouts.app')
@section('title', 'Log in')

@section('content')
    <div class="card" style="max-width:420px;margin:0 auto">
        <h2>Log in</h2>
        <p class="muted">Drivers and administrators must log in. Passengers may log in, or use the system as a guest.</p>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>
            <label style="font-weight:400"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
            <p><button class="btn" type="submit">Log in</button></p>
        </form>
        <p class="muted">Passenger without an account? <a href="{{ route('register') }}">Register</a> or <a href="{{ route('passenger') }}">continue as guest</a>.</p>
    </div>
@endsection
