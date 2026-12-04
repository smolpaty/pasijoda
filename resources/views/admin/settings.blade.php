@extends('layouts.app')
@section('title', 'Settings')

@section('content')
    @include('admin._nav')
    <h2>Settings</h2>
    <p class="muted">These are design values. The thesis defines them in Chapter 3; the numbers below are only starting values.</p>

    @php
        $labels = [
            'tau_m' => ['Matching tolerance τ (m)', 'Farthest a GPS point may be from the route and still count as on it.'],
            'sync_interval_s' => ['Synchronization interval T (s)', 'How often phones send and refresh data.'],
            'expiry_minutes' => ['Expiry (minutes)', 'A waiting indication with no heartbeat for this long expires.'],
            'stop_match_m' => ['Stop match distance (m)', 'An active indication within this distance of the jeepney counts as waiting at the stop.'],
            'lookahead_m' => ['Look-ahead window (m)', 'How far ahead passengers count as upcoming. 0 = no limit (equation 6 as written).'],
            'avg_stop_seconds' => ['Representative average stop duration t̄ (s)', 'From observation of ordinary PASIJODA pickup stops. Used for stop time avoided.'],
            'assumed_speed_kmh' => ['Assumed jeepney speed (km/h)', 'Only used to show the error bound (equation 5) to passengers.'],
            'stale_after_s' => ['Old position after (s)', 'A jeepney position older than this is labelled as old.'],
        ];
    @endphp

    <div class="card">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @foreach ($labels as $key => [$title, $help])
                <label for="{{ $key }}">{{ $title }}</label>
                <input id="{{ $key }}" type="number" step="any" min="0" name="{{ $key }}" value="{{ old($key, $values[$key]) }}" required>
                <div class="muted">{{ $help }}</div>
            @endforeach
            <p><button class="btn" type="submit">Save settings</button></p>
        </form>
    </div>
@endsection
