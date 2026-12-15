# MAP
Laravel ^10.10, PHP ^8.1, Blade, vanilla JS, Leaflet. Updated for the Dec 15 2026 revamp.

## Equations and services (app/Services)
| File | Does |
|---|---|
| GeoService | Eq 1-2 haversine |
| RouteService | Eq 3 position(lat,lng,tau); Eq 4 distanceAhead; cumulative distance; allFromDatabase() (cached, lines 1 and 2); splitAtTurnaround(); endpoints() |
| DisplayErrorService | Eq 5 |
| DemandService | Eq 6 ahead / nAhead / nearestAhead, optional line filter |
| RecommendationService | Eq 7 decide() |
| SusService | Eq 9 |
| DirectionService | decide(): which line a jeepney travels (position increasing) |
| PickupService | Orchestration: routes/lines/terminals/candidates; setWaiting, heartbeat, cancel, pickedUp; passengerState; updateVehiclePosition (batched fixes); driverState; recordOnBoard / driverOnBoard / setOnBoard / undoOnBoard; expireStale (lazy expiry), purgeOld |
| StopService | start() (zero demand inputs at t0), end(), classify() (stop type, Z flag, needs_review), reclassifyFor(), inTerminal() |
| DetectionService | Pickup detection: moved away, travel together, button, stop_count; confirmed / probable / uncertain; "Did you board?" |

Eq 8 (STA): Admin/AdminController::stops() = Z x avg_stop_seconds, plus zero demand percentage Z / pickup stops, per run and scenario.

## HTTP
- Pages: / /login /register /logout /passenger /driver /sus
- API (/api): GET route (lines); GET passenger/state; POST waiting; POST waiting/heartbeat; POST waiting/picked-up; POST waiting/still-waiting; DELETE waiting; driver: GET state, POST position (batch fixes), POST on-board, POST on-board/undo, POST stop/start, POST stop/end
- Admin (routes/admin.php): dashboard, drivers (+ approve), route (+ split, names), vehicles, drivers, runs (+ scenario, note), stops (+csv), calibration (+data), settings (+lock), sus
- Controllers: Api/{Passenger,Driver,Route}ApiController, Admin/AdminController (route lines via storeLines()), Admin/RunController, Auth, Driver, Home, Passenger, Sus. Exception: PickupException (code, status, extra), OffRouteException.

## Data (app/Models)
RoutePoint (line), Setting (cached per request; locked()), StopLog, SusResponse, User, Vehicle (line, on_route), WaitingIndication (line, closed_*, active_owner), VehiclePosition, OnBoardEvent, PassengerTrack, Run, ScenarioMark, ObserverNote.

## Commands / schedule
pickup:expire (every minute, cleanup), pickup:purge (hourly: retention), pickup:split-route [--dry], pickup:anonymize-passengers.

## Front end
- public/js: common.js (api, queue with unique keys, GPS, multi-line map, wake lock, clearLocal on logout), stopdetect.js (UMD, shared with calibration page), driver.js, passenger.js. public/sw.js (shell v5, no cross-page fallback, admin/login not cached).
- Views: resources/views/{admin/*, driver, passenger, layouts/app, auth, sus}. New admin views: runs, calibration. Dec 15: partials/{icon,leaflet,flash,password,error}.blade.php, admin/_nav (grouped sidebar), look and feel in docs/DESIGN.md, public/css/app.css (one design system file).

## Tests
tests/Unit/EquationsTest.php (9), tests/Unit/DirectionAndRouteTest.php (5), tests/Feature/UiPolishTest.php (4: dashboard Needs you, approve row flash, login error once), tests/Feature/DriverAccessTest.php (10: approval, plate, delete block), tests/Feature/PasijodaBehaviourTest.php (15, SQLite in memory via phpunit.xml, helper tests/Concerns/BuildsRoute.php). 46 tests pass in the sandbox (Dec 15).

## Conventions
Equations are static methods with the equation number in the doc comment. Settings via Setting::val(), never hardcoded. Migrations additive (2026_12_15_000001_add_approved_to_users is the newest).

Scripts: scripts/get-leaflet.ps1 (downloads Leaflet and markercluster into public/vendor/leaflet).
