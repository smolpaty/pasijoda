@extends('layouts.app')
@section('title', 'Settings')

@section('content')
    <h2>Settings</h2>
    <details class="how"><summary>How this works</summary>
        <p class="muted mt0">Design values. The thesis defines them in Chapter 3; the numbers are starting values. Values marked "initial" are untuned and need a pilot drive.</p>
    </details>

    @php
        $groups = [
            'Matching and display' => [
                'distance_threshold_m' => ['Distance threshold (m)', 'An active waiting indication within this straight-line distance of the stop position counts as waiting at that stop.'],
                'activity_window_min' => ['Activity window (min)', 'A waiting indication expires this long after the last sign of life (heartbeat).'],
                'tau_m' => ['Matching tolerance τ (m)', 'Farthest a GPS point may be from the route and still count as on it.'],
                'sync_interval_s' => ['Synchronization interval T (s)', 'How often phones send and refresh data.'],
                'lookahead_m' => ['Look-ahead window (m)', 'How far ahead passengers count as upcoming. 0 = no limit (equation 6 as written).'],
                'avg_stop_seconds' => ['Representative average stop duration t̄ (s)', 'From observation of ordinary pickup stops. Used for stop time avoided (equation 8).'],
                'assumed_speed_kmh' => ['Assumed jeepney speed (km/h)', 'Only used to show the error bound (equation 5).'],
                'stale_after_s' => ['Old position after (s)', 'A jeepney position older than this is labelled as old.'],
                'gps_max_accuracy_m' => ['Weakest GPS accuracy accepted (m)', 'Fixes worse than this are ignored (initial).'],
                'detection_radius_m' => ['Stop to indication link radius (m)', 'Largest distance between a stop and an indication for them to be linked when judging a pickup (initial).'],
            ],
            'Stop detection (initial, tune with the calibration page)' => [
                'stop_slow_speed_ms' => ['Slow speed (m/s)', 'Below this speed the jeepney counts as slowing.'],
                'stop_move_m' => ['Stopped if it moved less than (m)', 'Over the stop window.'],
                'stop_window_s' => ['Stop window (s)', 'Length of the window used for the check above.'],
                'stop_min_s' => ['Shortest stop (s)', 'A halt shorter than this is not a stop.'],
                'stop_resume_m' => ['Moving again after (m)', 'Distance from the stop position at which the stop ends.'],
                'terminal_radius_m' => ['Terminal radius (m)', 'Stops within this distance of a route end are terminal stops and are not counted (initial).'],
                'manual_plus_window_s' => ['Driver +1 window (s)', 'A +1 within this many seconds after a stop ends still belongs to that stop.'],
            ],
            'Pickup detection (initial)' => [
                'moved_away_speed_ms' => ['Moved away: speed (m/s)', 'Passenger faster than this counts as moving away from the stop.'],
                'moved_away_m' => ['Moved away: distance (m)', 'Distance from the waiting spot.'],
                'moved_away_readings' => ['Moved away: readings in a row', 'How many consecutive readings must agree.'],
                'travel_together_m' => ['Travel together: distance (m)', 'Passenger within this distance of the jeepney.'],
                'travel_together_confirm_s' => ['Travel together: seconds', 'How long it must hold.'],
                'travel_together_window_s' => ['Travel together: window (s)', 'Time after the stop in which it is checked.'],
                'ask_board_after_s' => ['Ask "Did you board?" after (s)', 'When only one signal is present.'],
                'new_spot_m' => ['New waiting spot (m)', 'Moving the waiting spot farther than this asks for confirmation.'],
                'direction_min_move_m' => ['Direction: least movement (m)', 'Movement needed to decide the direction of travel.'],
                'direction_window_s' => ['Direction: window (s)', 'Recent time used to decide it.'],
            ],
            'Data retention' => [
                'track_retention_min' => ['Passenger track kept for (min)', 'After the pickup is decided.'],
                'guest_retention_days' => ['Finished indications kept for (days)', ''],
                'position_retention_days' => ['Jeepney GPS trail kept for (days)', ''],
            ],
        ];
    @endphp

    <div class="card">
        @if ($locked)
            <p><strong>Settings are locked for the evaluation.</strong> Unlock them to make changes.</p>
        @endif
        @error('locked') <p class="text-bad">{{ $message }}</p> @enderror
        <form method="POST" action="{{ route('admin.settings.lock') }}">
            @csrf
            <input type="hidden" name="lock" value="{{ $locked ? 0 : 1 }}">
            <button class="btn small {{ $locked ? '' : 'grey' }}" type="submit">{{ $locked ? 'Unlock settings' : 'Lock settings for the evaluation' }}</button>
        </form>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @foreach ($groups as $title => $items)
                <h3>{{ $title }}</h3>
                @foreach ($items as $key => [$label, $help])
                    <label for="{{ $key }}">{{ $label }}</label>
                    <input id="{{ $key }}" type="number" step="any" min="0" name="{{ $key }}" value="{{ old($key, $values[$key]) }}" required {{ $locked ? 'readonly' : '' }}>
                    @if ($help)<div class="muted">{{ $help }}</div>@endif
                @endforeach
            @endforeach
            @unless ($locked)
                <p><button class="btn" type="submit">Save settings</button></p>
            @endunless
        </form>
    </div>
@endsection
