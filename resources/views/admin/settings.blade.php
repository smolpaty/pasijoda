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
            'activity_window_min' => ['Activity window (min)', 'A waiting indication counts as active only if its phone reported within this time.'],
            'distance_threshold_m' => ['Distance threshold (m)', 'An active indication within this distance of the stop counts as demand for that stop.'],
            'lookahead_m' => ['Look-ahead window (m)', 'How far ahead passengers count as upcoming. 0 = no limit (equation 6 as written).'],
            'avg_stop_seconds' => ['Representative average stop duration t̄ (s)', 'From observation of ordinary PASIJODA pickup stops. Used for stop time avoided.'],
            'assumed_speed_kmh' => ['Assumed jeepney speed (km/h)', 'Only used to show the error bound (equation 5) to passengers.'],
            'stale_after_s' => ['Old position after (s)', 'A jeepney position older than this is labelled as old.'],
            'guest_retention_days' => ['Keep finished indications (days)', 'Finished indications older than this are deleted by the daily cleanup.'],
        //12102026 start pat (lines)
            'new_spot_m' => ['New-spot distance (m)', 'A waiting passenger farther than this from the pin is asked to move it.'],
            'stop_speed_kmh' => ['Stop speed (km/h)', 'Slower than this counts as stopped.'],
            'stop_min_s' => ['Minimum stop (s)', 'Shorter pauses are ignored.'],
            'terminal_zone_m' => ['Terminal zone (m)', 'Stops this close to a line end never count toward Z.'],
            'manual_add_window_s' => ['Late +1 window (s)', 'A +1 this soon after a stop belongs to it.'],
            'max_accuracy_m' => ['Poorest GPS accepted (m)', 'Applies to waiting passengers.'],
            'direction_min_move_m' => ['Direction movement (m)', 'The jeepney must move this far before its direction is re-checked.'],
        //12102026 end pat
        ];
    @endphp

    @if ($locked)<div class="card"><strong>Settings are locked</strong> for the formal evaluation. Unlock on the server with <code>php artisan pickup:unlock-settings</code>.</div>@endif

    <div class="card">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @foreach ($labels as $key => [$title, $help])
                <label for="{{ $key }}">{{ $title }}</label>
                <input id="{{ $key }}" type="number" step="any" min="0" name="{{ $key }}" value="{{ old($key, $values[$key]) }}" required @disabled($locked)>
                <div class="muted">{{ $help }}</div>
            @endforeach
            <p><button class="btn" type="submit" @disabled($locked)>Save settings</button></p>
        </form>
        @unless ($locked)
            <form method="POST" action="{{ route('admin.settings.lock') }}" onsubmit="return confirm('Lock all settings for the formal evaluation?');">
                @csrf
                <p><button class="btn" type="submit">Lock settings</button></p>
            </form>
        @endunless
    </div>
@endsection
