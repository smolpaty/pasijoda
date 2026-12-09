# DELIVERY PLAN (Z1-Z4). Agreed Dec 9 2026. Read with PASIJODA_RULES.txt, HANDOUT.md.
Goal: implement all of docs/PLAN.md in 4 zips. Patrick tests later; he runs only
"php artisan migrate" and "php artisan test" at the end. Account may cut off, so
build in stages and send a small stage zip after each stage. Each zip includes updated
docs/HANDOUT.md and the STATUS line below. Final zip per Z is cumulative for that Z.

## Agreed assumptions (Working rule / Initial value, classmates confirm)
- Use PLAN.md working rules and initial values; no classmate answers yet.
- Rename keys: stop_match_m -> distance_threshold_m, expiry_minutes -> activity_window_min.
- Route in DB (1019 pts, imported Oct 21) is REAL, not dummy (Patrick, classmate made it).
  It is one closed loop ~16.04 km; Bayan turnaround near 8.59 km (14.3316, 120.9384).
  Split into outbound/return lines at the turnaround found from the data. Show the coordinates
  on the apply card for Patrick to check on a map. Do not use admin route import for the
  split (it cancels all active indications).
- Terminal zone radius 100 m around each line end (setting).
- Keep manual driver Start/End stop taps as fallback beside automatic detection.
- Settings lock ships OFF; Patrick turns it on before the formal evaluation.
- Untuned values to flag at the end: stop detection thresholds, terminal radius,
  moved-away speed, travel-together values, new-spot distance. Need a pilot drive.
- Vehicle 1 has stale on_board = 9 in the dump; reset in the migration.

## Code facts found (Dec 9, verified)
- Driver page already has a screen wake lock; passenger page does not (C11).
- common.js queue keeps only the latest request per key; on-board and stop events
  need a separate append-only queue with original timestamps (C7).
- Admin routeImport cancels every active indication (AdminController ~line 73).
- driver.js sends GPS every T s; stop detection needs a faster local watchPosition.
- WaitingIndication::active() checks status only (C2). startStop uses stop_match_m,
  no look-back, no type (C3, C8). endStop marks all within range as picked up (C13).
- Only 9 unit tests, equations only. Migrations are additive, dated 2026_10_17_00000N;
  new ones use 2026_12_xx names.
- Eq 8 STA is in AdminController stops(). Settings go through Setting::val(), never hardcoded.

## Z1  Definitions + data + route   (C1, C2, C16, C12, C6, PLAN 8.4, route split)
- One additive migration: new tables route_lines, vehicle_positions, on_board_events,
  passenger_tracks, runs, scenario_marks, observer_notes; new columns on
  waiting_indications (line, direction, closed_at, closed_reason, closed_confidence,
  credited_vehicle), stop_logs (type, run, scenario, line, in_terminal, nearest_distance,
  recommendation_at_start, review_flag...), vehicles (line, direction), route_points (line).
- Settings: paper names and values (20 m, 5 min), new keys from PLAN 8.2, lock switch,
  sus_benchmark and guest_retention in Setting::KEYS. SUS: above 68 above average, 68 average.
- active() also checks last_seen_at on every read; cron becomes cleanup only.
- Touch: config/pickup.php, Setting, PickupService, RouteService, AdminController,
  admin settings/route/sus views, tests.
- Accept: settings page shows new names and 20 m / 5 min; expiry works with scheduler off;
  SUS label correct at 67/68/69; migrate passes; two lines exist.

## Z2  Direction + pickup logic   (C5, C4, C14, C13, C3)
- RouteService per line; DemandService filters by line; jeepney direction from GPS movement
  (unknown at start/while stopped, keeps last line, switches at terminals).
- Passenger page suggests direction, passenger confirms; snap to chosen line.
- Driver view: route-ordered list with distance, total count, pins; STOP/CONTINUE stays main.
- Move-spot confirmation prompt (below drift setting = ignored silently).
- Pickup detection: moved-away, travelling-together (30-60 s), "I was picked up" button,
  expiry; confidence confirmed/probable/uncertain; closing reasons; "Did you board?" prompt;
  automatic +1 with driver undo; closing removes indication for every driver.
- Zero demand rule PLAN 6.2 (active at stop start, same line, within 20 m straight line).
- Fix setWaiting duplicate race and make on-board change atomic here.
- Accept: return-line passenger never shown to an outbound jeepney; lapsed indication =
  zero demand stop; active at 15 m = not zero demand.

## Z3  Stop detection + reliability   (C8, C11, C7, C10, C15)
- Driver phone: continuous GPS, state machine moving/slowing/stopped/moving, back-dated start,
  min duration, terminal exclusion, stop type from on-board events, raw trail saved.
- Stop log fields, zero demand percentage (Z / pickup stops x 100), STA per run/scenario/overall.
- Passenger wake lock, keep reporting until decided, GPS accuracy filter.
- Append-only offline queue for positions, on-board, stop events, passenger positions.
- Privacy: list of stored data, minimize; retention purge per settings; delete passenger
  tracks soon after pickup decided.
- Accept: scripted trail yields expected stops; queued events keep original times.

## Z4  Test tools + cleanup   (C9, C18, C19, C17)
- Run modes advice / record-only, runs, scenario marker panel (S1-S5), scripted test mode
  with adjustable clock (S5), automated tests FT-01..09 and S1..S5, log-sheet export,
  calibration page (replay saved GPS trail vs observer notes).
- C19 cheap fixes: seeded password, route cache per request, settings read cache, rate limit,
  indexes, service worker /passenger cache, Leaflet local copy. C17: HTTPS guidance only.
- Accept: php artisan test passes; export columns match the log sheet.

## Protected order if time runs short
Z1, Z2, Z3, Z4. Within Z4 first C9; C19 can slip.

## Delivery per zip
Zip keeps original paths. Apply card: unzip over C:\xampp\htdocs\pickupstop, commands
(php artisan migrate; php artisan test at the end), acceptance check, exact commit message.
Check PHP with php -l and JS with node --check where possible; Laravel itself cannot run
in the AI environment, say "not checked" for framework behavior.

## STATUS (update in every zip)
Z1: not started | Z2: not started | Z3: not started | Z4: not started
Last stage zip: none