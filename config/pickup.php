<?php

/*
|--------------------------------------------------------------------------
| Pickup stop optimization settings
|--------------------------------------------------------------------------
| Defaults only. The admin can override these on the Settings page; values
| are stored in the `settings` table. Status of each value (see docs/SETTINGS.md):
| Paper = defined by the thesis. Initial = starting value to tune in the pilot drive.
*/

return [
    // ---- Paper values -------------------------------------------------
    // Distance threshold (m): zero demand test, straight-line distance (Paper, Chapter 3).
    'distance_threshold_m' => 20,
    // Activity window (min): an indication with no refresh for this long lapses (Paper).
    'activity_window_min' => 5,
    // How far ahead (m) a passenger counts as upcoming. 0 = no limit (Decided).
    'lookahead_m' => 0,
    // Representative average duration of a pickup stop (s), from the observation sheet.
    'avg_stop_seconds' => 25,
    // SUS benchmark (Hyzy et al., 2022). Above = above average, exactly 68 = average.
    'sus_benchmark' => 68,

    // ---- Initial values (paper has none) -------------------------------
    // Matching tolerance tau (m): farthest a GPS point may be from a route line.
    'tau_m' => 30,
    // Synchronization interval T (s): how often phones send and refresh data.
    'sync_interval_s' => 10,
    // Speed (km/h) used only to display the error bound of equation 5.
    'assumed_speed_kmh' => 20,
    // A vehicle position older than this (s) is shown as stale.
    'stale_after_s' => 120,
    // GPS fixes with a worse accuracy (m) are ignored for decisions.
    'gps_max_accuracy_m' => 40,

    // ---- New values: tune in the pilot drive (docs/SETTINGS.md) --------
    // Larger radius (m) used to link a stop to a waiting indication when detecting a pickup.
    'detection_radius_m' => 40,
    // Terminal zone radius (m) around the two ends of the route lines.
    'terminal_radius_m' => 100,
    // Stop detection (driver phone): speed below which a slowdown starts (m/s),
    // movement below which the jeepney counts as stopped (m over stop_window_s),
    // minimum time stopped (s), movement from the stop spot that ends a stop (m).
    'stop_slow_speed_ms' => 3,
    'stop_move_m' => 6,
    'stop_window_s' => 5,
    'stop_min_s' => 5,
    'stop_resume_m' => 12,
    // Boardings (+1 events) count for a stop if entered within this many seconds after it ends.
    'manual_plus_window_s' => 90,
    // Passenger "moved away": minimum speed (m/s, above walking pace), distance (m), readings.
    'moved_away_speed_ms' => 3,
    'moved_away_m' => 40,
    'moved_away_readings' => 3,
    // Travelling together: stay within this distance (m) of the jeepney for this long (s),
    // checked for this long after it leaves (s).
    'travel_together_m' => 25,
    'travel_together_confirm_s' => 10,
    'travel_together_window_s' => 60,
    // Ask "Did you board?" this long (s) after a nearby stop ended with no signal.
    'ask_board_after_s' => 45,
    // Pressing "waiting" from a spot closer than this (m) to the old pin is treated as GPS drift.
    'new_spot_m' => 25,
    // Direction from GPS movement: minimum movement along a line (m) within a window (s).
    'direction_min_move_m' => 15,
    'direction_window_s' => 60,

    // ---- Retention (classmates to confirm) -----------------------------
    // Minutes to keep a passenger's position track after the pickup is decided.
    'track_retention_min' => 10,
    // Days to keep finished indications before purging.
    'guest_retention_days' => 30,
    // Days to keep the raw jeepney GPS trail.
    'position_retention_days' => 60,

    // Default map center (Dasmarinas). Only used until a route is imported.
    'map_center' => [14.3294, 120.9367],
];
