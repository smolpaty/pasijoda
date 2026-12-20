{{-- Restyled 15122026; was 12102026 pat Unified Auth. Same form fields and route. --}}
@extends('layouts.app')
@section('main_class', 'authpage')
@section('title', 'Log in')
@section('inline_errors', 'email,password')

@section('content')
    <div class="card narrow">
        @include('auth._tabs')
        <h2 class="mb-xs">Welcome back</h2>
        <p class="muted mt0">Commuters, drivers and admins log in here.</p>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="@error('email') is-bad @enderror">
            @include('partials.error', ['name' => 'email'])
            @include('partials.password', ['id' => 'password', 'name' => 'password', 'label' => 'Password', 'auto' => 'current-password'])
            <label class="check"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
            <details class="how"><summary>Forgot your password?</summary>
                <p class="muted mt0">Drivers: ask the admin to set a new one (Admin &gt; Drivers). Commuters: you can keep using the map as a guest, no account needed.</p>
            </details>
            <p class="mb0"><button class="btn big" type="submit">@include('partials.icon', ['ic' => 'user']) Log in</button></p>
        </form>
    </div>
    <div class="card narrow center">
        <p class="mt0 muted">Just riding? No account is needed.</p>
        <a class="btn out block" href="{{ route('passenger') }}">@include('partials.icon', ['ic' => 'pin']) Continue as guest</a>
    </div>
@endsection
