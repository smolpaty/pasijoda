@extends('layouts.app')
@section('title', 'Admin')

@section('content')
    <h2>Dashboard</h2>
    @php $anyRoute = false; foreach ($routes as $r) { if (!$r->isEmpty()) { $anyRoute = true; } } @endphp
    @if ($pending > 0 || !$anyRoute)
        <div class="card needs">
            <h3>Needs you</h3>
            <ul class="list">
                @if ($pending > 0)
                    <li><span class="badge warn">{{ $pending }}</span> {{ $pending === 1 ? 'driver is' : 'drivers are' }} waiting for approval. <a href="{{ route('admin.drivers') }}">Open Drivers</a></li>
                @endif
                @unless ($anyRoute)
                    <li><span class="badge bad">!</span> No route is loaded. <a href="{{ route('admin.route') }}">Import the route</a></li>
                @endunless
            </ul>
        </div>
    @endif

    <div class="grid stats">
        <div class="card stat"><div class="n">{{ $active }}</div><div class="muted">Waiting passengers now</div></div>
        <a class="card stat link" href="{{ route('admin.vehicles') }}"><div class="n">{{ $vehicles }}</div><div class="muted">Jeepneys</div></a>
        <a class="card stat link" href="{{ route('admin.drivers') }}"><div class="n">{{ $drivers }}</div><div class="muted">Drivers</div></a>
        <a class="card stat link" href="{{ route('admin.stops') }}"><div class="n">{{ $stops }}</div><div class="muted">Logged stops</div></a>
        <a class="card stat link" href="{{ route('admin.sus') }}"><div class="n">{{ $sus }}</div><div class="muted">SUS responses</div></a>
    </div>

    <div class="card">
        <h3>Established route</h3>
        @php $any = false; @endphp
        @foreach ($routes as $line => $r)
            @if (!$r->isEmpty())
                @php $any = true; @endphp
                <p>Line {{ $line }} ({{ $names[$line] }}): {{ count($r->points()) }} points, {{ number_format($r->length(), 0) }} m long.</p>
            @endif
        @endforeach
        @if (!$any)
            <p class="muted">None loaded yet.</p>
        @endif
    </div>
@endsection
