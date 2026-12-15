{{-- 12102026 start pat Unified Auth --}}
@extends('layouts.app')

@section('content')
    <div class="hero">
        <h1>PASIJODA Pickup Stop System</h1>
        <p class="muted">Dasmariñas Bayan–Paliparan route. Passengers indicate that they are waiting, and drivers see where passengers are waiting.</p>
    </div>

    <div class="card narrow">
        <h3>Just riding?</h3>
        <p>Mark that you are waiting and see how far an approaching jeepney is. No account is needed.</p>
        <p class="mb0"><a class="btn green" href="{{ route('passenger') }}">Continue as guest</a></p>
    </div>
    <p class="center muted">Drivers, administrators and passengers with an account: use <strong>Log in / Register</strong> at the top.</p>
@endsection
{{-- 12102026 end pat --}}
