<?php

/*
|--------------------------------------------------------------------------
| Pickup stop optimization settings
|--------------------------------------------------------------------------
| Defaults only. The admin can override these on the Settings page; the
| values are stored in the `settings` table. All of them are design values
| that the thesis defines in Chapter 3 (they are examples until then).
*/

return [
    // Matching tolerance tau (m): farthest a GPS point may be from the route
    // and still count as "on the route" (Chapter 2, Section 2.4.2).
    'tau_m' => 30,

    // Synchronization interval T (s): how often phones send/refresh data.
    'sync_interval_s' => 10,

    // Activity window (min): an indication counts as active only if it was
    // refreshed within this time (paper: 5 minutes).
    'activity_window_min' => 5,

    // Distance threshold (m): an active indication within this distance of
    // the stop counts as demand for the stop (paper: 20 m).
    'distance_threshold_m' => 20,

    // How far ahead (m) an indication counts as upcoming. 0 = no limit,
    // which matches N_ahead in Chapter 2 exactly.
    'lookahead_m' => 0,

    // Representative average duration of a pickup stop (s), from observation.
    'avg_stop_seconds' => 25,

    // Speed (km/h) used only to display the error bound of equation 5.
    'assumed_speed_kmh' => 20,

    // A vehicle position older than this (s) is shown as stale.
    'stale_after_s' => 120,

    // Days to keep finished guest/passenger indications before purging.
    'guest_retention_days' => 30,

    // 1 = settings are locked for the formal evaluation (admin cannot edit).
    // Normally stored in the settings table; unlock with pickup:unlock-settings.
    'settings_locked' => 0,

    //12102026 start pat (lines)
    // A new spot farther than this (m) from the pin asks the passenger to move it.
    'new_spot_m' => 30,

    // Movement (m) needed before the jeepney's direction is re-checked.
    'direction_min_move_m' => 20,

//12102026 start pat (auto stops)
    // Stop detection: slower than this speed for at least this long.
    'stop_speed_kmh' => 5,
    'stop_min_s' => 5,
    'terminal_zone_m' => 50,
    // A +1 entered within this time after a stop counts for that stop.
    'manual_add_window_s' => 90,
    // Passenger fixes less accurate than this (m) are ignored.
    'max_accuracy_m' => 50,
//12102026 end pat

    // Display labels of the two one-way lines.
    'line_names' => [1 => 'Terminal 1 to Terminal 2', 2 => 'Terminal 2 to Terminal 1'],
    //12102026 end pat

    // SUS benchmark (Hyzy et al., 2022).
    'sus_benchmark' => 68,

    // Default map center (Dasmarinas). Only used until a route is imported.
    'map_center' => [14.3294, 120.9367],
];
