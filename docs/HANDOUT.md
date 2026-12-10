# HANDOUT
Updated: 2026-12-10 (handout now) | Account: 1 | Base commit: fd30da3 (+ docs update 01). Delivered zip: pasijoda_v02_all.zip, applied by Patrick: not yet confirmed

## Status
Whole PLAN (C1-C19) is written in code in one delivery (pasijoda_v02_all.zip). It passed `php -l`, `node --check`, a Node stop-detector test, a pure-PHP test of DirectionService / splitAtTurnaround / DemandService (5 tests pass) and a split of the real 1019-point route. **Laravel itself was never run** (no vendor here): migrations, Blade views, controllers and the feature tests are unverified until Patrick runs them.

## Next task
1. Patrick applies the zip, runs `php artisan migrate`, then `php artisan pickup:split-route --dry`, checks the turnaround on a map, then `php artisan pickup:split-route`.
2. Run `php artisan test`; fix what fails (paste command + error lines only).
3. Click through admin (route, settings, runs, stops, calibration), driver and passenger pages on localhost; fix errors.
4. Then: classmates confirm Working rules (DECISIONS.md), pilot drive to tune the initial values (SETTINGS.md), HTTPS (HOSTING.md), lock settings before the formal evaluation.

## Pending small changes
- Leaflet and markercluster still load from unpkg.com (first load needs internet; the service worker keeps a copy afterwards). Vendoring needs the files downloaded into public/vendor, then edit the 5 view/layout references.
- FT-01..09 / S1..S5 numbering: paper tables not available to the AI. Tests are named by rule. Map them when the paper tables are shared.
- The 3 existing test accounts' password is still the old "password" (seeder no longer sets it; change in admin or re-seed on a fresh DB).

## Open questions for Patrick (default in brackets)
1. After split, are the direction names right? Auto names are "Toward Bayan" / "Toward Paliparan" by which end is nearer map_center. Rename on Admin > Route. [keep auto]
2. Is the 1019-point route the real route? Patrick said yes (classmate's work). Two real one-direction files, when available, replace the split halves (Admin > Route > Import, target 1 / 2).

## Left in the PLAN (nothing more the AI can build without input)
- Patrick: apply zip, migrate, split route, run tests, click through pages, report errors (Next task 1-3).
- Patrick + classmates: confirm Working rules (DECISIONS.md), give retention periods, baseline/record-only run decision, consent wording.
- Patrick: HTTPS for phones (HOSTING.md), pilot drive to tune initial values, then lock settings.
- Patrick: download Leaflet 1.9.4 + markercluster 1.5.3 into public/vendor so the AI can switch the 5 references off unpkg.
- Classmates: paper tables with FT-01..09 / S1..S5 so tests can be renamed; real one-direction route files (optional, replaces the split).

## Blockers
None in code. Waiting on classmates for the confirmations in DECISIONS.md.

## Known risks
- Untuned initial values: stop_slow_speed_ms 3, stop_move_m 6, stop_window_s 5, stop_min_s 5, stop_resume_m 12, terminal_radius_m 100, moved_away_* , travel_together_*, detection_radius_m 40, gps_max_accuracy_m 40. Use Admin > Test runs (observer taps "it stopped now") and Admin > Calibration.
- travel_together confirms a pickup without requiring an on-board +1 (deviation from PLAN 7.1; Working rule).
- Offline: stop start/end and on-board taps are queued per item with their own ids; a long offline spell with GPS batches fills phone storage slowly (each batch ~1 KB).

## Last session
Implemented all of PLAN in code: migration plan_alignment (two lines, closing data, history, runs, stop log fields), two-line routing + direction from GPS, lazy expiry, zero demand rule, stop classification, pickup detection, auto +1 with undo, batched GPS, stop detector (public/js/stopdetect.js), admin runs/calibration/settings lock/route split, privacy command, tests, docs.
