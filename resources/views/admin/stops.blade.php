@extends('layouts.app')
@section('title', 'Stop logs')
@section('main_class', 'wide')

@section('content')
    @include('admin._nav')
    <h2>Pickup stop logs</h2>

    <div class="grid stats">
        <div class="card stat"><div class="n">{{ $total }}</div><div class="muted">Pickup stops</div></div>
        <div class="card stat"><div class="n">{{ $z }}</div><div class="muted">Zero demand stops (Z){{ $total ? ', ' . round($z / $total * 100, 1) . '%' : '' }}</div></div>
        <div class="card stat"><div class="n">{{ $tBar }} s</div><div class="muted">Representative average stop (t&#772;), from Settings</div></div>
        <div class="card stat"><div class="n">{{ number_format($staObserved / 60, 1) }} min</div><div class="muted">Stop time avoided = Z &times; t&#772;</div></div>
    </div>

    <div class="card">
        <p class="muted" style="margin-top:0">
            A zero demand stop is a pickup stop where no active waiting passenger was recorded at the stop position when the stop started.
            Stop time avoided is an estimate: Z &times; the representative average stop duration from observation (set on the Settings page).
            @if ($meanLogged !== null)
                For comparison, the mean duration of the stops logged here is {{ number_format($meanLogged, 1) }} s, which would give {{ number_format($staLogged / 60, 1) }} min.
            @endif
        </p>
        <a class="btn small" href="{{ route('admin.stops.csv') }}">Download CSV</a>
    </div>

    <div class="card scroll">
        <table>
            <thead><tr><th>#</th><th>Jeepney</th><th>Driver</th><th>Started</th><th>Duration (s)</th><th>Route position (m)</th><th>Waiting at stop</th><th>Zero demand</th><th>Picked up</th><th>Type</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td>{{ $l->id }}</td>
                    <td>{{ $l->vehicle?->plate }}</td>
                    <td>{{ $l->driver?->name }}</td>
                    <td>{{ $l->started_at->format('Y-m-d H:i:s') }}</td>
                    <td>{{ $l->duration_s ?? 'in progress' }}</td>
                    <td>{{ number_format($l->route_pos_m, 0) }}</td>
                    <td>{{ $l->active_at_start }}</td>
                    <td>{{ $l->is_zero_demand ? 'Yes' : 'No' }}</td>
                    <td>{{ $l->picked_up_count }}</td>
                    <td>{{ $l->type ?? 'manual' }}{{ $l->in_terminal ? ' (terminal)' : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="muted">No stops logged yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
