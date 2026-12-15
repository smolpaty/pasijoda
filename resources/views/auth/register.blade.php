{{-- 12102026 start pat Unified Auth --}}
@extends('layouts.app')
@section('title', 'Register')

@section('content')
    @php $sel = old('role', $role); @endphp
    <div class="card narrow">
        @include('auth._tabs')
        <h2>Register</h2>
        <form method="POST" action="{{ route('register') }}">
            @csrf
            <label>I am a</label>
            <div class="row">
                <label style="font-weight:400"><input type="radio" name="role" value="passenger" @checked($sel === 'passenger')> Passenger</label>
                <label style="font-weight:400"><input type="radio" name="role" value="driver" @checked($sel === 'driver')> Driver</label>
            </div>
            <label for="name">Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>
            <div id="plate-box" @if ($sel !== 'driver') hidden @endif>
                <label for="plate">Jeepney plate number</label>
                <input id="plate" type="text" name="plate" value="{{ old('plate') }}" maxlength="20" placeholder="e.g. ABC 1234">
            </div>
            <label for="password">Password (at least 8 characters)</label>
            <input id="password" type="password" name="password" required>
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required>
            <p><button class="btn" type="submit">Create account</button></p>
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
{{-- 12102026 end pat --}}
