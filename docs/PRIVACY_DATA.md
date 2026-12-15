# PRIVACY_DATA (C10, Q8, Q13)
What PASIJODA stores about passengers. Periods are Initial values until the classmates set them.

| Data | Why | Kept |
|---|---|---|
| Account: name, e-mail, password hash (only if a passenger registers) | login | until `pickup:anonymize-passengers` after the study |
| Guest token (random id kept in the browser) | recognize a guest's waiting pin | on the indication; set to null by the anonymize command |
| Waiting indication: position, accuracy, line, times, how it closed | the system's purpose, and zero demand checks | guest_retention_days (30), then purged hourly |
| Passenger track: GPS fixes while waiting | pickup detection | track_retention_min (10) after the pickup is decided; all removed by the anonymize command |
| Jeepney GPS trail (drivers' vehicles) | calibration, direction | position_retention_days (60) |

Shown to commuters: a short notice before their first "I am waiting" on a phone (kept as ps_consent on the phone) and the /privacy page. The wording is a draft; the classmates confirm it.
SUS responses store a random device token (the same id as the guest token) only to stop the same phone answering twice.

Notes: the phone also keeps a queue, a route copy and the last state in localStorage; all `ps_*` keys and the runtime cache are cleared on logout. Passengers can use the app as guests without an account.
After the study: `php artisan pickup:anonymize-passengers` (asks for confirmation; `--force` skips it).
