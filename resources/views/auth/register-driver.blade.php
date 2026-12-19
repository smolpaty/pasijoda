{{-- 12102026 start pat Driver Register --}}
@extends('layouts.app')
@section('main_class', 'authpage')
@section('title', 'Driver registration')

@section('content')
    <div class="card narrow">
        <h2>Driver account</h2>
        <p class="muted">After you register, the administrator must assign your jeepney before you can use the driver screen.</p>
        <form method="POST" action="{{ route('register.driver') }}">
            @csrf
            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>
            <label for="password">Password (at least 8 characters)</label>
            <input id="password" type="password" name="password" required>
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required>
            <p class="mb0"><button class="btn big" type="submit">@include('partials.icon', ['ic' => 'wheel']) Register as driver</button></p>
        </form>
        <p class="muted">Passenger? <a href="{{ route('register') }}">Register here</a>.</p>
    </div>
@endsection
{{-- 12102026 end pat --}}
