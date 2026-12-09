# MAP
Laravel ^10.10, PHP ^8.1, Blade views, vanilla JS, Leaflet. Verified against the code in the Dec 5 2026 baseline (commit fd30da3).

## Equations and services (app/Services)
| File | Lines | Does |
|---|---|---|
| GeoService.php | 25 | Eq 1-2 haversine distance |
| RouteService.php | 136 | Eq 3 position(lat,lng,tau) -> s and off-route delta; Eq 4 distanceAhead(sJeepney,sPickup); builds cumulative distance from route_points; ONE route line only |
| DisplayErrorService.php | 24 | Eq 5 display error bound, maxInterval, kmhToMs |
| DemandService.php | 37 | Eq 6 ahead(), nAhead(), nearestAhead(): "ahead" = s >= s(jeepney), no direction |
| RecommendationService.php | 35 | Eq 7 decide(nAhead,capacity,onBoard): CONTINUE if full, CONTINUE if none ahead, else STOP |
| SusService.php | 34 | Eq 9 score(), mean() |
| PickupService.php | 296 | Orchestration: setWaiting, cancelWaiting, myIndication, passengerState, updateVehiclePosition, activeIndications, driverState, setOnBoard, startStop, endStop, indicationsNear, expireIndications, purgeOld |

Eq 8 (STA): Admin/AdminController stops stats reads avg_stop_seconds as t-bar (line ~197). No zero demand percentage yet (C8).

## Settings
- config/pickup.php: defaults. app/Models/Setting.php: Setting::val(name) reads the `settings` table, falls back to config. Setting::KEYS = keys the admin can edit (see SETTINGS.md).

## HTTP
- Pages (routes/web.php): / , /login, /register, /logout, /passenger (guest or user), /driver (role:driver), /sus, /sus/thanks
- API (prefix /api): GET route; GET passenger/state; POST/DELETE waiting; driver (role:driver): GET state, POST position, POST on-board, POST stop/start, POST stop/end
- Admin (routes/admin.php, role:admin): dashboard, route import, vehicles CRUD, drivers CRUD, stops + stops.csv, settings, sus
- Controllers: Api/PassengerApiController, Api/DriverApiController, Api/RouteApiController, Admin/AdminController, AuthController, DriverController, HomeController, PassengerController, SusController
- Middleware: EnsureRole. Exception: OffRouteException.

## Data (app/Models, database/migrations)
- Models: RoutePoint, Setting, StopLog, SusResponse, User (roles passenger/driver/admin), Vehicle, WaitingIndication (status active/cancelled/picked_up/expired)
- Tables: users, route_points, vehicles, waiting_indications, stop_logs, sus_responses, settings (+ Laravel defaults). 11 migrations, listed in SETTINGS.md.

## Scheduled
- app/Console/Kernel.php: pickup:expire every minute (ExpireIndications), pickup:purge daily (PurgeOldIndications).

## Front end
- Views: resources/views/{admin/*, auth/*, sus/*, layouts/app, home, passenger, driver}.blade.php
- Scripts: public/js/{common,passenger,driver}.js. PWA: public/sw.js, public/manifest.webmanifest.

## Tests
- tests/Unit/EquationsTest.php only: 9 unit tests (haversine, cumulative lengths, route positions, off-route rejected, route distance, display error, passengers ahead, stop rule, SUS). No feature tests for FT-01..09 or S1..S5 yet (C9).

## Conventions
- Equations are static methods with the equation number in the doc comment. Keep that.
- Settings go through Setting::val(), never hardcoded.
- Migrations additive, dated 2026_10_17_00000N.
