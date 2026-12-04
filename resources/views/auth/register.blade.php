@extends('layouts.app')
@section('title', 'Register')

@section('content')
    <div class="card" style="max-width:420px;margin:0 auto">
        <h2>Passenger account</h2>
        <p class="muted">An account is optional. Drivers receive their accounts from the administrator.</p>
        <form method="POST" action="{{ route('register') }}">
            @csrf
            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>
            <label for="password">Password (at least 8 characters)</label>
            <input id="password" type="password" name="password" required>
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required>
            <p><button class="btn" type="submit">Create account</button></p>
        </form>
    </div>
@endsection
