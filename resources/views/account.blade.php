{{-- 12102026 start pat Account --}}
@extends('layouts.app')
@section('title', 'My account')
@section('inline_errors', 'plate,current_password,password')

@section('content')
    {{-- 19122026 ai: wrapper classes only, for the two-column layout on wide screens (DECISIONS Dec 19 desktop) --}}
    <div class="card acct">
        <h2>My account</h2>
        {{-- 15122026 ai: role as a badge (DECISIONS UI-2) --}}
        <p class="muted">{{ auth()->user()->name }} &middot; {{ auth()->user()->email }} <span class="badge">{{ ['admin' => 'Admin', 'driver' => 'Driver', 'passenger' => 'Commuter'][auth()->user()->role] ?? ucfirst(auth()->user()->role) }}</span></p>
        <div class="acct-cols">
        @if (auth()->user()->isDriver())
            <section>
            <h3>My jeepney</h3>
            <form method="POST" action="{{ route('account.vehicle') }}">
                @csrf
                <label for="plate">Plate number</label>
                {{-- 19122026 ai: no autocorrect or spellcheck on the plate (DECISIONS Dec 19 phone fixes) --}}
                <input id="plate" type="text" name="plate" value="{{ old('plate', auth()->user()->vehicle?->plate) }}" required maxlength="20" autocapitalize="characters" autocorrect="off" spellcheck="false" class="plate @error('plate') is-bad @enderror">
                @include('partials.error', ['name' => 'plate'])
                <p class="muted">{{-- 15122026 ai --}}If you change your jeepney, the admin must approve it again before you can drive.
                    Status: <span class="badge {{ auth()->user()->approved ? 'ok' : 'warn' }}">{{ auth()->user()->approved ? 'Approved' : 'Waiting for approval' }}</span></p>
                {{-- 19122026 ai: main-button rule (full width, icon), DECISIONS Dec 19 mobile consistency --}}
                <p><button class="btn big" type="submit">@include('partials.icon', ['ic' => 'bus']) Save jeepney</button></p>
            </form>
            </section>
        @endif
        <section>
        <h3>Change password</h3>
        <form method="POST" action="{{ route('account.password') }}">
            @csrf
            @include('partials.password', ['id' => 'current_password', 'name' => 'current_password', 'label' => 'Current password', 'auto' => 'current-password'])
            @include('partials.password', ['id' => 'password', 'name' => 'password', 'label' => 'New password (at least 8 characters)', 'auto' => 'new-password'])
            @include('partials.password', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'label' => 'Confirm new password', 'auto' => 'new-password'])
            <p class="mb0"><button class="btn big" type="submit">@include('partials.icon', ['ic' => 'check']) Change password</button></p>
        </form>
        </section>
        </div>
    </div>
@endsection
{{-- 12102026 end pat --}}
