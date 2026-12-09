# SETTINGS
State as of Dec 5 2026 baseline (commit fd30da3). Source: config/pickup.php, Setting::KEYS, SQL dump (latest data Nov 25 2026).

## Setting values (code now vs paper/plan)
| Key | Code now | Paper / PLAN | Status | Editable in admin |
|---|---|---|---|---|
| tau_m | 30 | 30 (initial, paper has none) | Initial value | yes |
| sync_interval_s | 10 | 10 (initial, paper has none) | Initial value | yes |
| expiry_minutes | 10 | 5 (activity window) | MISMATCH, fix in C1 | yes |
| stop_match_m | 30 | 20 (distance threshold) | MISMATCH, fix in C1 | yes |
| lookahead_m | 0 (no limit) | none | Decided (Q9) | yes |
| avg_stop_seconds | 25 | from observation sheet | Initial value | yes |
| assumed_speed_kmh | 20 | display only (Eq 5) | Initial value | yes |
| stale_after_s | 120 | display only | Initial value | yes |
| guest_retention_days | 30 | classmates to set | config only, NOT editable, purge reads config directly | no |
| sus_benchmark | 68 | 68, above = above average, 68 = average | Decided | config only (used in AdminController sus()) |
| map_center | 14.3294, 120.9367 | n/a | n/a | config only |

The `settings` table in the dump has no rows, so every value above comes from config defaults.
New settings the PLAN needs (section 8.2) do not exist yet: terminal zone radius, stop detection thresholds, manual +1 window, new-spot distance, travel-together values, retention periods, settings lock.

## Localhost setup
- Windows, XAMPP (C:\xampp\htdocs\pickupstop), VSCode, PowerShell.
- PHP ^8.1, Laravel ^10.10, Sanctum ^3.3, MySQL.
- .env.example: DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_PORT=3306, DB_DATABASE=pasijoda_pickup, DB_USERNAME=root, empty password, APP_URL=http://127.0.0.1:8000
- Seeder accounts (DatabaseSeeder): admin@pasijoda.test and driver@pasijoda.test, password "password" (change before field tests). Sample vehicle PASIJODA-001, capacity 18.
- Run: php artisan serve (or XAMPP Apache), php artisan migrate, php artisan db:seed.
- Git: private repo github.com/smolpaty/pasijoda, branch main.

## Migrations applied (11, from dump)
2014_10_12_000000_create_users_table; 2014_10_12_100000_create_password_reset_tokens_table; 2019_08_19_000000_create_failed_jobs_table; 2019_12_14_000001_create_personal_access_tokens_table; 2026_10_17_000001_add_role_to_users_table; 2026_10_17_000002_create_route_points_table; 2026_10_17_000003_create_vehicles_table; 2026_10_17_000004_create_waiting_indications_table; 2026_10_17_000005_create_stop_logs_table; 2026_10_17_000006_create_sus_responses_table; 2026_10_17_000007_create_settings_table

## Database snapshot notes (docs/db/pasijoda_pickup.sql, Nov 25 2026)
- route_points holds 1019 points (not the 7-point seed), so a route was imported on Oct 21. One line only. Check whether it is the real Bayan-Paliparan route.
- Test rows exist in stop_logs and waiting_indications. Vehicle 1 has stale on_board = 9.
- stop_logs columns: vehicle_id, driver_id, lat, lng, route_pos_m, active_at_start, is_zero_demand, started_at, ended_at, duration_s, picked_up_count. No stop type, run, scenario, line or nearest-distance (C8).
- waiting_indications columns: user_id, guest_token, lat, lng, accuracy_m, route_pos_m, off_route_m, status, vehicle_id, client_time, last_seen_at. No line, closed_at, closed_reason (C5, C13).
