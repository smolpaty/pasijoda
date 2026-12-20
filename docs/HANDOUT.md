# HANDOUT
Updated: 2026-12-20 | Applied by Patrick: yes (migrations run on the local database on 20 Dec)

## Status
The revamp plus the UI polish batch is built and sandbox-tested: driver approval, jeepney-delete block, same-plate note, new design system on every page (DESIGN.md), local Leaflet script, cleanup, docs. Sandbox: `php -l`, `node --check`, `view:cache`, `php artisan test` (46 passed), and a browser run of register driver -> approval -> driver screen -> counter -> passenger waiting and cancel. **Not tested on a real phone, real GPS or a live map** (the sandbox has no map tiles or GPS).

## Next task
1. HTTPS hosting (PD12), then test on a real phone with real GPS.
2. Pilot drive: tune the initial values, then lock the settings.

## Database and layout batch (20 Dec, approved by Patrick)
Done: the two 15 Dec migrations are applied; the 10 early stop logs with overwritten start times were cleared (backup kept outside the repo); admin Drivers and Stop logs show as cards below 1400 px; driver counter buttons stay round and the night button stays beside the plate on small phones. Tests: 59 passed. Layout checked in headless Chrome from 320 to 1920 px with demo data, not on a real phone.

## Consistency batch (20 Dec, approved by Patrick)
Done: Tagalog removed; night mode on admin and error pages; calibration loads the current stop detection; privacy page follows Settings; "Commuter" for the role; admin headings match the menu; shared route map and password field; unused driver sign-up page deleted. See DECISIONS.md.

## Pending
- PD11 FT-01..09 / S1..S5 names: paper tables not available; tests are named by rule.
- PD12 HTTPS and hosting (HOSTING.md): open. Phones need HTTPS for GPS.
- Classmates confirm Working rules (DECISIONS.md); retention periods; consent wording; baseline run decision.
- Pilot drive to tune the untuned initial values (SETTINGS.md); lock settings before the formal evaluation.
- Real one-direction route files (optional; replaces the split halves).

## Safety, screens and motion batch (15 Dec, approved by Patrick)
Done: SUS one-per-phone + admin exclude + rate limit; login and register limits; styled error pages; logged-out driver goes to login and back; forgot-password help on login; commuter consent notice and /privacy page; "Almost here!" alert, waiting timer card, Show me, folded list, first-time guide; driver landscape layout, PARA bar, automatic night mode; SUS one statement per screen; admin live map, zero demand charts, SUS spread chart; live count on start screen; role badge; motion (DESIGN.md, Motion). Tests: 59 passed (8 new in SafetyAndScreensTest). Checked in headless Chrome on a throwaway SQLite copy: start, commuter (guide, consent, waiting card), driver portrait and landscape, SUS form, admin dashboard map and SUS chart, 404 page.
Not seen in a browser: the "Almost here!" alert and the PARA bar (need a moving jeepney with a known direction), Tagalog versions of the new texts, the Stop logs charts (no demo stop logs).
Run after pulling: `php artisan migrate` (adds sus_responses.device_token and excluded), `php artisan view:clear`.

## Improvements batch (15 Dec, asked by Patrick: "fix all")
Done: wake lock no longer stacks listeners and is released when waiting ends; a 419 fetches a fresh token from /api/csrf and retries once (no reload loop); commuter page stops polling while hidden unless waiting; Leaflet committed in public/vendor/leaflet; nearest-jeepney headline; direction as buttons; "Add to home screen" offer; Tagalog for start, commuter and driver screens; migration drops unused stop_logs.type, stop_logs.nearest_m and onboard_events; README seeded-password note fixed. Tests: 51 passed (5 new in LanguageAndSessionTest).
Run after pulling: `php artisan migrate`, `php artisan view:clear`.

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
