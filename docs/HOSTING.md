# HOSTING (C17, Q16)
Phones only give GPS to pages served over HTTPS (localhost is the only exception). Plain http://192.168.x.x:8000 will not work on a phone.

## While building (no cost)
1. `php artisan serve` on the laptop.
2. In VSCode open the Ports panel, forward port 8000, set visibility Public. Use the https URL it gives.
3. Put that URL in .env as APP_URL (https://...) and run `php artisan config:clear`. The app then builds https links (AppServiceProvider) and trusts the proxy (TrustProxies).
The laptop must stay on and awake during a test. The URL changes if the forward is recreated.

## Before field tests
Use a host with SSL (any shared or cloud host that offers Let's Encrypt). Steps: upload the project, set .env (DB, APP_URL https), `composer install --no-dev`, `php artisan migrate --force`, `php artisan pickup:split-route`, point the web root to public/, add a cron `* * * * * php artisan schedule:run`. Change all seeded passwords. Patrick decides the host; the AI guides the steps.
Turn on gzip (or Brotli) compression for .css, .js and .html on the host (most hosts have it on; on Apache it is mod_deflate). Measured Dec 19 2026 on a slow-4G, 4x slower-CPU phone profile: start screen shows in about 1.1 s, commuter map in about 1.6 s; the commuter screen's own files are about 300 KB uncompressed (local server) and about 100 KB compressed, most of it the map library.
