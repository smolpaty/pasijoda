# HANDOUT
Updated: 2026-12-15 | Single account (Patrick uses only this one now) | Delivered: one big zip (revamp) | Applied by Patrick: not yet

## Status
The revamp plus the UI polish batch is built and sandbox-tested: driver approval, jeepney-delete block, same-plate note, new design system on every page (DESIGN.md), local Leaflet script, cleanup, docs. Sandbox: `php -l`, `node --check`, `view:cache`, `php artisan test` (46 passed), and a browser run of register driver -> approval -> driver screen -> counter -> passenger waiting and cancel. **Not tested on a real phone, real GPS or a live map** (the sandbox has no map tiles or GPS).

## Next task
1. Patrick applies the zip (steps in the delivery message), runs `php artisan migrate`, `php artisan view:cache`, `php artisan test` (expect 46 passed) and `scripts\get-leaflet.ps1`.
2. Click through the checklist: login/register, driver approval, driver screen, passenger waiting, admin Drivers, jeepney delete block, route page, settings lock.
3. Report only the errors (command + error lines).
4. Then push the whole project to GitHub.

## Pending
- PD11 FT-01..09 / S1..S5 names: paper tables not available; tests are named by rule.
- PD12 HTTPS and hosting (HOSTING.md): open. Phones need HTTPS for GPS.
- Classmates confirm Working rules (DECISIONS.md); retention periods; consent wording; baseline run decision.
- Pilot drive to tune the untuned initial values (SETTINGS.md); lock settings before the formal evaluation.
- Real one-direction route files (optional; replaces the split halves).
- Leftover unused DB columns `type`, `nearest_m` on stop_logs and table `onboard_events` (from add_auto_stops migration): never read by code, harmless.

## UI polish batch (15 Dec, approved by Patrick)
Done: duplicate login line removed; (i) detail links; passenger direction label hidden; driver status line merged; admin intros collapsed; dashboard "Needs you" card and clickable stats; offline chip; GPS help; password Show/Hide, capital plates, errors under fields; Account approval badge; counter bump, STOP pulse, button rise, success fade, grey placeholders, Approve row flash. Fixed after screenshots: admin Drivers and Jeepneys tables now stack on phones; passenger map no longer hides the jeepney list.
Not done on purpose: undo countdown bar (the code has no undo time window, only a dismiss); map pin drop (cannot be seen in the sandbox).

## Known risks
- Untuned initial values: stop_slow_speed_ms 3, stop_move_m 6, stop_window_s 5, stop_min_s 5, stop_resume_m 12, terminal_radius_m 100, moved_away_*, travel_together_*, detection_radius_m 40, gps_max_accuracy_m 40.
- travel_together confirms a pickup without requiring an on-board +1 (deviation from PLAN 7.1; Working rule).
- Offline queues fill phone storage slowly (each GPS batch about 1 KB).
- Driver approval: an existing driver stays approved after the migration; a driver who changes the plate must be approved again.

## Last session
Revamp: A1 backend fixes (approval, delete block, plate lookup), A2 cleanup (dead view, duplicate Leaflet includes, plate lookup), new design system and UI on every page, docs (DESIGN, DECISIONS, HANDOUT, SETTINGS, MAP), tests (DriverAccessTest, 10 tests). Older handouts are in HISTORY.md.
