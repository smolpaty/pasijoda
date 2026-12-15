{{-- 12102026 start pat Unified Auth --}}
@extends('layouts.app')
@section('title', 'Log in')

@section('content')
    <div class="card narrow">
        @include('auth._tabs')
        <h2>Log in</h2>
        <p class="muted">Administrators, drivers and passengers all log in here.</p>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required>
            <label style="font-weight:400"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
            <p><button class="btn" type="submit">Log in</button></p>
        </form>
    </div>
@endsection
{{-- 12102026 end pat --}}
