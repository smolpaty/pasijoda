# SETTINGS
State after the Dec 15 2026 revamp (no setting added or changed). Source of defaults: config/pickup.php. Editable keys: Setting::KEYS (Admin > Settings). Status: Decided / Working rule / Initial value (untuned: needs a pilot drive).

## Values
| Key | Default | Status | Meaning |
|---|---|---|---|
| distance_threshold_m | 20 | Decided (Q10) | Indication within this straight-line distance of the stop counts as waiting there (renamed from stop_match_m, was 30) |
| activity_window_min | 5 | Decided (Q10) | Indication expires this long after last heartbeat (renamed from expiry_minutes, was 10) |
| tau_m | 30 | Initial value | Route matching tolerance |
| sync_interval_s | 10 | Initial value | T: phone send/refresh interval |
| lookahead_m | 0 | Decided (Q9) | 0 = no limit |
| avg_stop_seconds | 25 | Initial value | t-bar for STA (Eq 8), from observation |
| assumed_speed_kmh | 20 | Initial value | display error bound (Eq 5) |
| stale_after_s | 120 | Initial value | position label "old" |
| gps_max_accuracy_m | 40 | Initial value | worse fixes ignored |
| detection_radius_m | 40 | Initial value | links a stop to indications when judging pickups |
| terminal_radius_m | 100 | Initial value | stops this close to a route end are terminal stops (not counted) |
| stop_slow_speed_ms / stop_move_m / stop_window_s / stop_min_s / stop_resume_m | 3 / 6 / 5 / 5 / 12 | Initial value | stop detector (public/js/stopdetect.js) |
| manual_plus_window_s | 90 | Decided (Q6e) | driver +1 after a stop still belongs to it |
| moved_away_speed_ms / moved_away_m / moved_away_readings | 3 / 40 / 3 | Initial value | pickup signal "moved away" |
| travel_together_m / _confirm_s / _window_s | 25 / 10 / 60 | Initial value | pickup signal "travel together" |
| ask_board_after_s | 45 | Initial value | "Did you board?" prompt |
| new_spot_m | 25 | Initial value | farther than this = new spot, needs confirmation (Q11b) |
| direction_min_move_m / direction_window_s | 15 / 60 | Initial value | direction decision from GPS |
| track_retention_min | 10 | Initial value (Q13: classmates give periods) | passenger track kept after pickup decided |
| guest_retention_days | 30 | Initial value (Q13) | finished indications kept (now editable) |
| position_retention_days | 60 | Initial value | jeepney GPS trail kept |
| line1_name / line2_name | auto | n/a | text names of the directions (Admin > Route) |
| settings_locked | 0 | Decided (Q10) | 1 = Settings and Route import refuse changes; switch on before the formal evaluation |
| sus_benchmark, map_center | 68; 14.3294, 120.9367 | Decided / n/a | config only |

## Localhost setup
- Windows, XAMPP (C:\xampp\htdocs\pickupstop), VSCode, PowerShell. PHP ^8.1, Laravel ^10.10, MySQL.
- .env: DB_DATABASE=pasijoda_pickup, root, empty password, APP_URL=http://127.0.0.1:8000. Optional SEED_PASSWORD (seeder prints a random password when unset).
- Run: php artisan serve; php artisan migrate; php artisan pickup:split-route (once); php artisan test (needs pdo_sqlite; uses in-memory SQLite, never the real DB).
- Git: private repo github.com/smolpaty/pasijoda, branch main.

## Migrations
The 11 original ones (2026_10_17 ... plus Laravel defaults) and 2026_12_10_000001_plan_alignment (additive: route_points.line, vehicles.line/on_route, indication closing data + unique active_owner, vehicle_positions, on_board_events, passenger_tracks, runs, scenario_marks, observer_notes, stop_logs new columns, fix of stop_logs.started_at ON UPDATE on MySQL). It backfills existing indications to line 1 and legacy stops to type pickup.

## Route
The dump holds one 1019-point out-and-back loop (16.04 km). Turnaround at point 482 (14.3284504, 120.9329416); halves 7881 m and 8157 m. `pickup:split-route` (or Admin > Route > Split) makes line 1 (start to turnaround) and line 2 (back). Lines share most roads; direction is decided from GPS movement and the passenger confirms theirs.

Dec 15 2026: 2026_12_15_000001_add_approved_to_users (users.approved boolean, default true, so existing accounts stay approved; self-registered drivers are saved with approved = false).
Leaflet: run `powershell -ExecutionPolicy Bypass -File scripts\get-leaflet.ps1` once to fill public/vendor/leaflet (tracked in git).
