{{-- 12102026 start pat Account --}}
@extends('layouts.app')
@section('title', 'My account')

@section('content')
    <div class="card narrow">
        <h2>My account</h2>
        <p class="muted">{{ auth()->user()->name }} &middot; {{ auth()->user()->email }} &middot; {{ auth()->user()->role }}</p>
        @if (auth()->user()->isDriver())
            <h3>My jeepney</h3>
            <form method="POST" action="{{ route('account.vehicle') }}">
                @csrf
                <label for="plate">Plate number</label>
                <input id="plate" type="text" name="plate" value="{{ old('plate', auth()->user()->vehicle?->plate) }}" required maxlength="20">
                <p><button class="btn" type="submit">Save jeepney</button></p>
            </form>
        @endif
        <h3>Change password</h3>
        <form method="POST" action="{{ route('account.password') }}">
            @csrf
            <label for="current_password">Current password</label>
            <input id="current_password" type="password" name="current_password" required>
            <label for="password">New password (at least 8 characters)</label>
            <input id="password" type="password" name="password" required>
            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required>
            <p><button class="btn" type="submit">Change password</button></p>
        </form>
    </div>
@endsection
{{-- 12102026 end pat --}}
