@extends('layouts.app')
@section('title', 'Admin')

@section('content')
    @include('admin._nav')
    <h2>Dashboard</h2>
    <div class="grid stats">
        <div class="card stat"><div class="n">{{ $active }}</div><div class="muted">Waiting passengers now</div></div>
        <div class="card stat"><div class="n">{{ $vehicles }}</div><div class="muted">Jeepneys</div></div>
        <div class="card stat"><div class="n">{{ $drivers }}</div><div class="muted">Drivers</div></div>
        <div class="card stat"><div class="n">{{ $stops }}</div><div class="muted">Logged stops</div></div>
        <div class="card stat"><div class="n">{{ $sus }}</div><div class="muted">SUS responses</div></div>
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
            <p>No route is loaded. <a href="{{ route('admin.route') }}">Import the route</a> before testing.</p>
        @endif
    </div>
@endsection
