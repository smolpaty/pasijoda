# PASIJODA Pickup Stop System (Laravel 10)

Web-based passenger-demand-driven pickup stop optimization system for PASIJODA jeepneys
(Dasmariñas Bayan–Paliparan route). It implements the features in Chapter 1 (waiting indication,
jeepney distance display, passenger-demand view, stop recommendation) and the equations in
Chapter 2, Section 2.4, as a Progressive Web App.

## Requirements
- PHP 8.1 or higher (with `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`)
- Composer
- MySQL (for example XAMPP)
- An internet connection in the browser (Leaflet, marker clustering and OpenStreetMap tiles load from CDNs)

## Set up
```bash
git clone https://github.com/smolpaty/pasijoda.git
cd pasijoda
composer install
copy .env.example .env          # Windows. On Linux/macOS: cp .env.example .env
php artisan key:generate
```
1. Create an empty MySQL database named `pasijoda_pickup` (phpMyAdmin), or change `DB_DATABASE` in `.env`.
2. Check `DB_USERNAME` and `DB_PASSWORD` in `.env` (XAMPP default: `root` and empty).
3. Optional: add `SEED_PASSWORD=your-password` to `.env` to choose the password of the sample accounts.
4. Create the tables, the route and the sample accounts (no .sql file is needed):
```bash
php artisan migrate --seed
php artisan serve
```
Open http://127.0.0.1:8000

`php artisan migrate --seed` only creates tables and adds sample rows. It never drops existing data.
(Do not use `migrate:fresh`, it deletes the database tables.)

Keep this running in a second terminal so waiting indications expire and old records are purged:
```bash
php artisan schedule:work
```

## Accounts (from the seeder; change the passwords)
| Role | Email | Password |
|---|---|---|
| Admin | admin@pasijoda.test | printed once by `php artisan migrate --seed` (or `SEED_PASSWORD` in .env) |
| Driver | driver@pasijoda.test | same as the admin |
| Passenger | passenger@pasijoda.test | same as the admin (optional: guest mode needs no account) |

Drivers must log in. Only the admin creates driver accounts (Admin > Drivers).
Passengers can use guest mode (a random token kept in the browser) or register.
A passenger, guest or logged in, has at most one active waiting indication at a time.

## The route
The seeder loads the Dasmariñas Bayan–Paliparan route, one line per direction, from `database/seeders/data/route.json`.
To replace it, import another route at **Admin > Route** (GeoJSON LineString with
`[longitude, latitude]` pairs, or one `latitude,longitude` pair per line). The importer computes
the cumulative distances once with the haversine formula.
The route direction is the order of the points (start = Dasmariñas Bayan side if you import it that way).

## Where the equations are
| Equation | Code |
|---|---|
| 1–2 Haversine | `app/Services/GeoService.php` |
| 3 Position along the route (with tolerance τ) | `app/Services/RouteService.php` (`position`) |
| 4 Route distance | `RouteService::distanceAhead`, used in `PickupService` |
| 5 Display error bound | `app/Services/DisplayErrorService.php` (shown on the passenger screen) |
| 6 Waiting passengers ahead | `app/Services/DemandService.php` |
| 7 Stop recommendation rule | `app/Services/RecommendationService.php` |
| 8 Stop time avoided | `Admin > Stop logs` (`AdminController::stops`) |
| 9 SUS score | `app/Services/SusService.php`, form at `/sus`, results at Admin > SUS results |

The tests in `tests/Unit/EquationsTest.php` reproduce the worked examples of the equations document
(139 m, route positions 70/210/360/500 m, 150 m ahead, 72 m error bound, capacity 18 gives Continue, SUS 85).
Run them with `php artisan test` (or `vendor/bin/phpunit`).

## Design values to set in Chapter 3 (Admin > Settings)
Matching tolerance τ, synchronization interval T, expiry minutes, stop match distance, look-ahead window,
representative average stop duration, assumed speed, and the "old position" limit. The values in
`config/pickup.php` are only starting values.

## How it works
- **Passenger:** taps "I am waiting here". The phone sends its GPS position; the server matches it to the route
  (equation 3) and stores one active waiting indication. The page repeats the position every T seconds as a
  heartbeat. The passenger sees each jeepney's distance along the route (equation 4) with an error bound (equation 5).
- **Driver:** the phone sends the jeepney position every T seconds. The screen shows waiting passengers ahead and along the
  route (equation 6), a STOP or CONTINUE banner (equation 7), and the on-board counter (entered by the driver).
  "Start stop" and "End stop" log pickup stops. A stop with no active indication at the stop position is a zero demand
  stop. Ending a stop marks the indications at that stop as picked up. The screen asks the browser to stay awake,
  because a locked phone stops location updates.
- **Offline:** updates that cannot be sent are kept on the phone (only the latest per kind) and are sent when the
  connection returns. A service worker keeps the app files available.
- **Map clustering** of close pins is a display feature only. Counts and recommendations use the stored indications.

## Important notes
- **HTTPS:** browsers allow GPS and service workers only on `localhost` or HTTPS. `php artisan serve` on your laptop works.
  For tests on phones, serve the app over HTTPS (for example a tunnel service or a server with a certificate).
- **Starting values:** the settings are initial values until you tune them in the pilot drive.
- **Not included in this version:** the expert ISO/IEC 25010 questionnaire, handling of direction of travel (the
  route has one direction), and multiple routes.
- **OpenStreetMap tiles** are fine for a small pilot. Heavy use needs another tile provider.
- Passenger and driver positions are personal data. Only active indications are shown to drivers, finished records
  are purged after `guest_retention_days` (default 30), and drivers never see who a passenger is.
