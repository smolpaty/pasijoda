{{-- Restyled 15122026; was 12102026 pat Unified Auth. Same form fields and route. --}}
@extends('layouts.app')
@section('main_class', 'authpage')
@section('title', 'Create account')
@section('inline_errors', 'name,email,plate,password')

@section('content')
    @php $sel = old('role', $role); @endphp
    <div class="card narrow">
        @include('auth._tabs')
        <h2 class="mb-xs">New to PASIJODA?</h2>
        <p class="muted mt0">Choose who you are, then fill in your details.</p>
        <form method="POST" action="{{ route('register') }}">
            @csrf
            <div class="seg" role="radiogroup" aria-label="I am a">
                <label><input type="radio" name="role" value="passenger" @checked($sel === 'passenger')><span>Commuter</span></label>
                <label><input type="radio" name="role" value="driver" @checked($sel === 'driver')><span>Driver</span></label>
            </div>
            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" class="@error('name') is-bad @enderror">
            @include('partials.error', ['name' => 'name'])
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" class="@error('email') is-bad @enderror">
            @include('partials.error', ['name' => 'email'])
            <div id="plate-box" @if ($sel !== 'driver') hidden @endif>
                <label for="plate">Jeepney plate number</label>
                <input id="plate" type="text" name="plate" value="{{ old('plate') }}" maxlength="20" placeholder="e.g. ABC 1234" autocapitalize="characters" autocorrect="off" spellcheck="false" class="plate @error('plate') is-bad @enderror">
                @include('partials.error', ['name' => 'plate'])
                <p class="muted mt0">The admin checks your plate number before you can drive.</p>
            </div>
            @include('partials.password', ['id' => 'password', 'name' => 'password', 'label' => 'Password (at least 8 characters)', 'auto' => 'new-password'])
            @include('partials.password', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'label' => 'Confirm password', 'auto' => 'new-password'])
            <p class="mb0"><button class="btn big" type="submit">@include('partials.icon', ['ic' => 'user']) Create account</button></p>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('input[name=role]').forEach(function (r) {
            r.addEventListener('change', function () {
                document.getElementById('plate-box').hidden = (document.querySelector('input[name=role]:checked').value !== 'driver');
            });
        });
    </script>
@endpush
