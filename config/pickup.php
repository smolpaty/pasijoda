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

    // Minutes without a heartbeat before an active waiting indication expires.
    'expiry_minutes' => 10,

    // Distance (m) within which an active indication counts as "at the stop"
    // when a pickup stop is logged (zero demand stop test).
    'stop_match_m' => 30,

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

    // SUS benchmark (Hyzy et al., 2022).
    'sus_benchmark' => 68,

    // Default map center (Dasmarinas). Only used until a route is imported.
    'map_center' => [14.3294, 120.9367],
];
