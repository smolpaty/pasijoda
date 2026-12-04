# PASIJODA: final plan for bringing the code in line with the thesis paper

Plan v2, written November 26, 2026. It builds on the save point from November 25, 2026 and replaces the patched notes in `PASIJODA_code_alignment_plan.md` with one clean document.

Sources: `thesis.zip` (the code, 141 files) and `THESIS_NG_MGA_HALIMAW.txt` (first draft, Chapters 1 to 3).

---

## 0. How to read this plan

- **Section 1** says what the goal is and why the work is needed.
- **Sections 2 to 4** describe the system and how it should behave once the work is done.
- **Sections 5 to 8** are the detailed specifications: routes, indications, stops, pickups, counting, test runs, settings and data.
- **Sections 9 to 11** are the actual work: code changes, schedule, and risks.
- **Sections 12 to 14** list what is still needed from other people, the paper checklist for the classmates, and a glossary.
- **Section 15** is the full decision log.

Words used for status: **Decided** means the user made the call. **Working rule** means I filled a gap with a recommendation and the paper authors (the classmates) must confirm it. **Initial value** means a number to be tuned in the pilot drive, not a final one.

---

## 1. The goal

The thesis claims that a jeepney can skip stops where nobody is waiting, and that a mobile system can tell the driver when to stop and when to keep going. The paper promises to prove it with:

- a count of zero demand stops (Z) and the percentage of pickup stops that were zero demand,
- an estimate of the stop time avoided, STA = Z x average stop duration,
- a functional test table (FT-01 to FT-09) and five preset scenarios (S1 to S5),
- a System Usability Scale score (SUS) compared with 68,
- an expert review against ISO/IEC 25010.

Those numbers are only honest if the software computes things exactly the way the paper defines them. The software was built first and the paper kept moving, so the two drifted apart.

**The goal of this work is to make the code do what the paper says, so the evaluation numbers hold up at the defense.**

The rules of the project:

1. The paper is the specification and the code follows it.
2. The user does not edit the paper. The classmates do.
3. Where the paper is unclear or contradicts itself, the user's answer becomes a working decision here, and the classmates confirm it or change it (section 13).

---

## 2. The system in short

A jeepney on the Bayan to Paliparan route (Dasmariñas) has no fixed stops. Drivers stop wherever someone might be waiting, and many of those stops are for nobody. Each empty stop costs seconds, and across a day it adds up.

Four features, as the paper commits to them:

1. **Waiting indication.** A passenger presses a button and the app records their GPS position as a waiting passenger. It stays alive only while the app keeps refreshing it, and lapses after the activity window (5 minutes).
2. **Distance display.** A waiting passenger sees how far each approaching jeepney is, measured along the route, with a note about how reliable the number is.
3. **Passenger demand view.** The driver sees the waiting passengers ahead on the route.
4. **Stop recommendation.** The driver gets a clear STOP or CONTINUE, based on whether anyone is waiting ahead and whether the jeepney has room.

Users: passengers (anonymous or with an account), drivers, and an admin.

Technology as built: Laravel (PHP) with a MySQL-style database, Blade views, vanilla JavaScript, Leaflet maps on OpenStreetMap, and a service worker so it installs as a PWA. The math (Eq 1 to 9) is clean and labeled in the code; it already matches the paper.

| Concern | Where it lives now |
|---|---|
| Settings | `config/pickup.php`, `app/Models/Setting.php` |
| Distances (Eq 1, 2) | `app/Services/GeoService.php` |
| Position along the route (Eq 3) and distance ahead (Eq 4) | `app/Services/RouteService.php` |
| Display error bound (Eq 5) | `app/Services/DisplayErrorService.php` |
| Passengers ahead (Eq 6) | `app/Services/DemandService.php` |
| STOP/CONTINUE rule (Eq 7) | `app/Services/RecommendationService.php` |
| Orchestration (waiting, on board, stops, state payloads) | `app/Services/PickupService.php` |
| STA = Z x average stop duration (Eq 8) | `app/Http/Controllers/Admin/AdminController.php` |
| SUS scoring (Eq 9) | `app/Services/SusService.php` |
| JSON API | `app/Http/Controllers/Api/` |
| Screens and scripts | `resources/views/`, `public/js/`, `public/sw.js` |
| Scheduled cleanup | `app/Console/Kernel.php` |

---

## 3. What was wrong on the save point date

The code already follows the paper for the math. The gaps were in definitions and in the evaluation setup:

| Problem | Effect |
|---|---|
| Defaults were 30 m and 10 min; the paper says 20 m and 5 min. | The zero demand test and expiry used the wrong values. |
| Expiry depended on a once-a-minute scheduled job; demand queries never checked `last_seen_at`. | FT-02 and S5 would fail; with no scheduler on the host, old demand never expires. |
| The zero demand test ran once at a driver tap, with no look at the indication's state at that moment. | Z was not computed the way the paper defines it. |
| One route line and one direction; "ahead" meant further along that line. | A jeepney going the other way would see the wrong passengers. The real route uses different roads for the two halves. |
| Stops were driver taps with no type, no run or scenario tag, no percentage on the stats page. | The log could not be mapped to the paper's test sheet. |
| Ending any stop marked everyone within 30 m as picked up, boarded or not. | Demand disappeared or lingered wrongly. |
| Only positions and waiting indications went through the offline queue. | On-board changes and stops were lost offline. |
| No history tables, although the ERD has them. | No way to replay or audit a run. |
| The passenger page had no screen wake lock. | A locked phone stopped the refresh, the indication expired, and a real waiting passenger turned a stop into a false zero demand. |
| Settings could be edited anytime. | Values could change mid-evaluation. |
| No way to run Tables 10 and 11. | The paper's own tests were not runnable. |

---

## 4. How the system should work end to end

```
PASSENGER PHONE                       SERVER                            DRIVER PHONE
---------------                       ------                            ------------
picks a direction (system suggests,
passenger confirms)
presses "waiting" ---GPS point-->     snap point to the route line
                                      of that direction (Eq 3)
                                      reject if farther than tolerance
                                      store waiting indication
refreshes about every T (10 s) --->   keeps indication active
(wake lock on, positions queued                                         GPS about once a second,
 if offline)                                                            stop detection runs locally,
                                                                        uploads every T
                                      <------ vehicle position -------
                                      jeepney direction from GPS
                                      movement; match to a route line
                                      N_ahead = active passengers on
                                      that line at s >= s(j), no limit  (Eq 6)
                                      STOP if N_ahead > 0 and seat free (Eq 7)
<--- distance to jeepney (Eq 4) ---
<--- error bound (Eq 5) -----------
                                      --- STOP/CONTINUE banner + route-ordered
                                          list + map pins ---------------------->

a jeepney slows to a halt (detected on the driver's phone):
   inside a terminal zone  -> logged, excluded from Z
   on-board count went up  -> pickup stop
   count went down         -> drop-off
   no change               -> not a pickup
pickup stop + no indication active at the stop's start, same line,
within 20 m                -> zero demand stop (counts toward Z)

a waiting passenger is picked up by ANY jeepney:
   confirmed or probable   -> indication closed for every driver,
                              reason saved; if a PASIJODA jeepney took
                              them, its on-board count goes up automatically

SUS form in the app -> score (Eq 9) -> admin compares with 68
```

Offline: phones keep a queue in local storage and a cached copy of the last state, and resend with their original timestamps when the connection returns.

---

## 5. Specification: routes, direction and the passenger side

### 5.1 Two route lines (Decided, Q14, Q14b)

The two halves of the trip use different roads, so the system stores **two route lines**: Bayan to Paliparan (outbound) and Paliparan to Bayan (return). Each has its own distance coordinate s, measured from its start. Admin imports two files (GeoJSON LineStrings in [longitude, latitude] order). The seeded route is a 7-point placeholder, so every distance is wrong until the real files are loaded.

### 5.2 Direction (Decided, Q4, Q4b, Q4c)

- **Jeepney:** direction is worked out automatically from GPS movement. The system compares recent positions along each candidate line and picks the line on which s is increasing. It is "unknown" for the first few readings of a trip and while stopped; it keeps the last known line until a clear change. At the terminals it switches lines.
- **Passenger:** the system suggests a direction (for example from the side of the road), and the passenger picks or confirms it when pressing "waiting". The passenger's choice wins. The chosen direction decides which line the pin snaps to. GPS error can be as large as the road width, so a guess alone is never trusted.
- **Recommendation:** only passengers on the same line as the jeepney count as "ahead".

### 5.3 Waiting indication rules

| Rule | Decision |
|---|---|
| Off the route | Rejected with a message ("not on the route"). Route tolerance starts at 30 m; the paper has no value (Decided, Q3). |
| Activity window | 5 minutes since the last refresh. Checked at every demand read, not left to the cleanup job (Q2, Q10). |
| New press from a new spot | Ask the passenger to confirm moving the pin. On confirm, the old indication is replaced. A shift smaller than a setting (GPS drift) is ignored silently (Decided, Q11b). |
| Pickup location | The spot where the passenger pressed "waiting". Each press is its own location; no fixed list, no grouping (Decided, Q1; Chapter 3 and the ERD must be reworded). |
| Lookahead | No limit. Every active passenger ahead on the line counts (Decided, Q9). STOP therefore shows whenever anyone is waiting anywhere ahead. |
| Passenger privacy | Anonymous guest (random token not linked to a person) or an account. Keep personal data to the minimum (Decided, Q8). |
| Retention | Keep records during the study, delete personal data after the study, delete passenger position tracks soon after the pickup is decided. Exact periods are for the classmates (Decided, Q13). |

### 5.4 Passenger page reliability

Screen wake lock while waiting. Keep reporting position until the pickup is decided. Queue positions locally when offline and upload them with timestamps. Ignore poor GPS fixes using the accuracy value each reading carries. Show a clear "Did you board?" prompt when the system cannot tell (section 7.3).

---

## 6. Specification: stops, Z and STA

### 6.1 The chain from "slowing down" to a number in Z (Decided, Q6 to Q6f)

1. **Sample GPS on the driver's phone.** Continuous readings (about one per second), each with its accuracy. Only the upload stays at the interval T. Detection runs locally, so it works offline.
2. **Detect the stop.** A state machine: moving, slowing, stopped, moving. "Stopped" is decided by how little the phone moved over a few seconds, not by its reported speed (GPS speed is noisy near zero). The start time is back-dated to when the slowdown began; the end is when the jeepney moves away. A minimum duration filters out blips.
3. **Exclude terminal stops.** A stop inside a terminal zone around Bayan or Paliparan is logged with `in_terminal = true` and never counts toward Z.
4. **Classify the stop.** On-board changes are recorded as separate events (+1 and -1), not just a running total, because a net count hides a stop where two got off and one got on. Any +1 during the stop makes it a pickup stop. Only -1 makes it a drop-off. No events means not a pickup. Only a stop where someone boarded is a pickup stop (Q6f).
5. **Run the zero demand test at the stop's start time.** Count indications that were active at that moment, on the same route line as the jeepney, within 20 m (straight-line) of the stop position. If the count is zero, the stop is a zero demand stop.
6. **Store everything.** See section 8 (data). Also keep the raw GPS trail so a stop can be re-checked.
7. **Report.** Z, the percentage of pickup stops that were zero demand (Z / pickup stops x 100), and STA = Z x average stop duration, per run, per scenario and overall.

### 6.2 "Active at the stop's start" (Working rule, Q2)

An indication was active at time t0 if it was created at or before t0, not closed before t0, and refreshed within the activity window before t0. This needs a closing time and reason on every indication, which the code did not keep.

### 6.3 What the rule means, and its limits

- Because only boarding stops count, empty stops where nobody boarded never enter Z. In the field tests everyone who boards has pressed "waiting", so Z mostly counts boardings the system had no demand record for (an indication that lapsed, was too far from the stop, or was pressed late). The classmates must confirm this matches the paper's definition of a pickup stop.
- 20 m is close to normal GPS error. A jeepney that stops 30 m past a waiting passenger counts as zero demand even if the passenger walks up and boards. The nearest-indication distance is saved for every stop so borderline calls can be reviewed.
- A driver who forgets to tap in real use makes Z come out low. A "needs review" flag marks stops with no explanation when an observer is present.

### 6.4 Counting boardings (Decided, Q6d, Q6e)

- **Field tests:** the on-board count is fully automatic. Everyone who boards has pressed "waiting", so each confirmed or probable pickup of a passenger onto a PASIJODA jeepney adds +1 to that jeepney's count. No driver tapping.
- **Real use:** automatic for app users, plus the driver's manual +1 for passengers without the app, counted for a stop if entered within **90 seconds after it ends** (initial value, a setting).
- The driver sees automatic entries and can undo one if it was wrong, so nobody is counted twice. Undoing does not reopen the indication.

---

## 7. Specification: pickup detection

### 7.1 Signals (Decided, Q11)

1. **Moved away.** After a jeepney stops near the passenger, their phone moves along the route faster than walking pace over several readings in a row. Works for any jeepney, including ones not running PASIJODA. Reason saved as "left" when no PASIJODA jeepney is involved.
2. **Travelling together.** A PASIJODA jeepney stops within the distance threshold of the indication, its on-board count goes up, and the passenger's phone stays close to it for about **30 to 60 seconds** after it leaves (not 3 minutes: many rides are shorter, and other drivers would keep seeing STOP for someone already aboard). Evaluate on every reading, and confirm after a few seconds of moving together.
3. **Passenger taps "I was picked up".** A backup.
4. **Expiry.** The indication lapses after the activity window.

### 7.2 Confidence levels (Decided, Q11c)

- **Confirmed:** two signals agree. Closed for every driver.
- **Probable:** one signal only. Closed for every driver, with the signal recorded.
- **Uncertain:** no signal. The passenger is asked "Did you board?" and the indication expires after the activity window if there is no answer.

Closing reasons: boarded a PASIJODA jeepney, left (other transport or walked away), cancelled by the passenger, expired. Each closing also stores the jeepney credited (if any), the confidence level and the signals used.

### 7.3 Situations where the system cannot be sure

| Situation | What goes wrong | Solution |
|---|---|---|
| Phone locked, in a pocket or in the background | No position updates reach the server | Wake lock on the waiting page. Save positions on the phone and upload them later with timestamps, so detection runs on them afterward. |
| Passenger boards a jeepney without PASIJODA | No stop or count to match | Use the phone moving away at more than walking pace. Reason "left". |
| Passenger boards a PASIJODA jeepney and the phone has no signal | The proximity check never completes | Server-side backup: a PASIJODA jeepney stops within the distance threshold of an indication and its count goes up, so close the nearest indication, one per count increase, even if the passenger's phone is silent. |
| GPS drift (about 20 m in built-up areas) | Boarding looks like "not close enough", or a bystander looks close | Use each reading's accuracy value, require several readings in a row, save the accuracy with the decision. |
| Two or three PASIJODA jeepneys close together | Unclear which one was boarded | Credit the jeepney nearest to the passenger during the travel-together check. |
| Ride shorter than the check window | Passenger gets off before the check finishes | Evaluate on every reading, confirm after a few seconds of moving together. |
| Passenger walks off or takes a tricycle | Looks like boarding | Accept it. They no longer wait at that spot. Reason "left". |
| Jeepney is full or does not stop | Nothing moves | The indication stays active; only the "moved away" rule closes it. |
| Phone or driver phone offline during the boarding | Other drivers see stale demand until data arrives | Process queued data by timestamp when it arrives. The activity window caps how long stale demand can last. |
| Group shares one phone | One indication, several people board | Known limitation, or an optional "number of people" field if the classmates want it. |

---

## 8. Specification: test runs, settings and data

### 8.1 How the tests are run (Decided, Q5, Q5b, Q5c; adviser: test in PASIJODA)

- Real drivers on the real PASIJODA route.
- Passengers in the scenario runs are **teammates and recruited volunteers**, standing at preset spots and pressing "waiting" on cue. Chapter 3 says the development team runs the tests, so volunteers are an addition the classmates must approve, with instructions and consent.
- One full one-way trip takes 30 to 60 minutes, so **one trip carries all five scenarios in sequence**, each on its own stretch of the route. A researcher taps start and end of each scenario in a test panel (the **scenario marker**), and everything logged in between is tagged. Chapter 3 says each run follows one scenario, so the classmates must reword it.
- **3 repetitions** means 3 one-way trips in advice mode.
- **Two modes (Working rule):** *advice* (the driver sees STOP/CONTINUE and follows it) and *record-only* (advice hidden, the driver drives normally, the system records everything). The baseline run lets you show a reduction. Whether the baseline is used is for the adviser and classmates to decide, and the code supports both. With the baseline, that is 6 one-way trips, about one field day.
- Every stop also saves the recommendation shown at its start, so advice can be checked against the known correct answer for each scenario even in record-only mode.

### 8.2 Settings (all editable by the admin until the lock)

| Setting | Value | Source |
|---|---|---|
| Distance threshold for the zero demand test | 20 m | Paper |
| Activity window | 5 min | Paper |
| Route tolerance (tau) | 30 m | Initial; paper has no value |
| Sync interval T | 10 s | Initial (the code's value); paper has no value |
| Lookahead | none | Decided |
| Average stop duration | from the observation sheet | Paper |
| SUS benchmark | 68; above is above average, exactly 68 is average | Paper, Decided |
| Stop detection: movement below which the jeepney counts as stopped | to be set in the pilot | New |
| Stop detection: minimum time stopped | to be set in the pilot | New |
| Terminal zone radius | to be set | New |
| Manual +1 window after a stop ends | 90 s | Initial |
| Passenger "moved away": minimum speed and distance | to be set in the pilot (above walking pace) | New |
| Travel-together: distance and time after departure | about the distance threshold and 30 to 60 s | Initial |
| New-spot distance (below it, no confirmation prompt) | to be set (just above GPS drift) | New |
| Retention periods | to be set by the classmates | New |
| Settings lock | on once the formal evaluation starts | Decided, Q10 |

### 8.3 Calibrating the new values (Decided, Q-D)

On day 5 the team drives a pilot trip. The driver phone records the raw GPS trail, an observer notes each real stop, and the trail is replayed through stop and pickup detection with candidate values until detected stops match the notes. Then the values are frozen and the settings locked. This needs the calibration tool (C18).

### 8.4 Data changes (proposed)

| Table | Change |
|---|---|
| Route lines | Two lines (outbound, return); route points get a line identifier. |
| Waiting indications | Add line and direction, accuracy, `closed_at`, `closed_reason`, `closed_confidence`, credited vehicle. |
| Vehicles | Add current line and direction. |
| Vehicle positions (new) | Vehicle, lat, lng, accuracy, speed, recorded time, run. |
| On-board events (new) | Vehicle, delta, source (auto, manual, undo), indication if any, recorded time, run. |
| Passenger tracks (new, short-lived) | Indication, lat, lng, accuracy, recorded time. Deleted soon after the pickup is decided. |
| Runs (new) | Vehicle, mode (record-only or advice), trip number, start and end. |
| Scenario marks (new) | Run, scenario code (S1 to S5), start and end. |
| Stop logs | Start (back-dated) and end, position with accuracy, line and s, `in_terminal`, type, events, active-indication count, nearest-indication distance, `zero_demand`, recommendation at start, run, scenario, review flag. |
| Observer notes (new) | Trail or run, noted stop time, note. For calibration. |

---

## 9. Code changes

Nothing is changed yet. The code follows the paper, so these bring it in line.

| # | Change | Acceptance check |
|---|---|---|
| C1 | Defaults become 20 m and 5 min; rename settings to the paper's terms (distance threshold, activity window). | Settings page shows the new names and values. |
| C2 | Check the activity window on every demand read; the scheduled job only does cleanup. | FT-02 and S5 pass with the scheduler turned off. |
| C3 | Zero demand test uses the rule in 6.2 and only counts pickup stops. | A scripted stop with a lapsed indication returns zero demand; one with an active indication at 15 m does not. |
| C4 | Driver screen: route-ordered list with distance to each passenger, total count, map pins, kept short; STOP/CONTINUE banner stays the main element. | List order matches distance along the line. |
| C5 | Two route lines and direction: import two files, indications store their line, jeepney direction from GPS movement, recommendations use only passengers on the same line, passenger direction suggestion and confirmation. | A passenger on the return line never appears for an outbound jeepney. |
| C6 | History tables for positions and on-board events. | A run can be replayed from the database. |
| C7 | Offline queue also covers on-board changes, stop events and passenger positions, with original timestamps. | Airplane-mode test: events sent later keep their times. |
| C8 | Automatic stop detection on the driver's phone, terminal zones, type from boarding events, new stop log fields, percentage of zero demand, STA. | Pilot trail replay produces the noted stops. |
| C9 | Run modes (record-only and advice), runs and scenario marker panel, scripted test mode with an adjustable clock (for S5), automated tests for FT-01 to FT-09 and S1 to S5, export shaped like the log sheet. | Tests pass; export matches the sheet's columns. |
| C10 | Passenger accounts and guests both stay; minimize stored personal data. | A list of exactly what is stored per passenger exists. |
| C11 | Passenger page: wake lock, keep reporting after pressing "waiting", filter poor GPS fixes. | Indication stays alive for 10 minutes with the screen locked. |
| C12 | Settings lock for the formal evaluation. | Locked settings cannot be edited. |
| C13 | Pickup detection with signals, confidence levels and reasons; automatic +1 with driver undo; closing removes the indication from every driver; "Did you board?" prompt; "I was picked up" button. | Each row of 7.3 has a test or a documented manual check. |
| C14 | Confirmation when a passenger presses "waiting" from a new spot. | Move prompt appears beyond the drift setting only. |
| C15 | Cleanup job follows the agreed retention periods; passenger tracks deleted soon after a pickup is decided. | Old data removed on schedule. |
| C16 | SUS wording: above 68 is above average, exactly 68 is average. | Admin SUS page shows the correct label at 67, 68, 69. |
| C17 | HTTPS for phone GPS: VS Code port forwarding while building; a hosting service with SSL before the field tests. | Phones open the app over HTTPS and share GPS. |
| C18 | Calibration tool: save raw GPS trails, take an observer's list of real stops, replay a trail through stop and pickup detection with chosen settings, show detected versus noted stops. | Replay output lists matches and misses. |
| C19 | Parked until the end: route rebuilt on every request, settings read from the database repeatedly, no rate limiting on guest and driver endpoints, a race in `setWaiting` that can create duplicate indications, non-atomic on-board changes, missing composite indexes, seeded password "password", service worker caches `/passenger` for everyone, Leaflet loaded from unpkg, every phone polls every 10 s. | No effect on thesis results. |

---

## 10. Schedule (planned by you)

Four pre-sprint days (two on a weekend, two on weekdays), day 5 in-house testing, day 6 field testing.

| Day | Plan |
|---|---|
| 1 (weekend) | C1, C2, C3, C16: settings, expiry, zero demand rule, SUS wording. Load the two route files. |
| 2 (weekend) | C5 and C4: direction handling, per-line recommendations, driver list, passenger direction. C14: confirm-new-spot prompt. |
| 3 (weekday) | C8, C13, C11: stop detection, stop records, automatic counting, pickup detection, passenger page reliability. |
| 4 (weekday) | C9, C12, C18, C17: run modes and scenario marker, test mode and automated tests, settings lock, calibration tool, HTTPS hosting. C6 and C7 as time allows. |
| 5 | In-house testing and fixing, plus the pilot drive to set the new values from real GPS data, then freeze and lock the settings. |
| 6 | Field testing on the real route: 3 one-way trips in advice mode, plus 3 in record-only mode if approved. |

---

## 11. Risks

| Risk | What to do |
|---|---|
| Four days is tight for C1 to C18. | If time runs out, protect this order: definitions (C1 to C3), routes and direction (C5), stop detection and logging (C8), pickup detection (C13), run modes (C9). C6, C7, C10, C15 and C19 can slip. |
| I cannot run the Laravel app in my environment, so every change must be run and checked on your side. | Day 5 is a testing and fixing day, not a rehearsal. Ask for output or errors and I fix them. |
| The two route files and the classmates' confirmations are needed before day 1. | Ask for them now. |
| Detection thresholds are guesses until real GPS data exists. | Pilot drive on day 5 and the calibration tool. |
| 20 m is close to GPS error, so borderline stops are unavoidable. | Save nearest-indication distance and accuracy; review borderline cases. |
| Z only counts boarding stops, which may not match the paper's argument. | Classmates confirm the definition of a pickup stop. |
| Tracking a passenger after pickup conflicts with the paper's anonymity promise. | Classmates approve it and give retention periods. |
| One field day for 3 to 6 trips. | Scenario marker layout; if the baseline is approved, plan a second day or fewer repetitions. |

---

## 12. Still needed from other people

- **Two route files** (GeoJSON, one per direction), from the classmates or drawn on geojson.io.
- **The classmates' confirmation** of every working rule in section 13, and values for the new settings.
- **The adviser's and classmates' decision** on the record-only baseline.
- **`composer.json` and `.env.example`** (never the real `.env`), so changes match the installed Laravel and PHP versions.
- **A hosting choice** with SSL before the field tests.

---

## 13. Checklist for the classmates (the paper side)

The code follows the paper, so the paper has to say these things.

- **Q1:** reword Chapter 1, Chapter 3 and the ERD so a pickup location is the spot where "waiting" is pressed. Remove the predefined pickup locations, "nearest pickup location" and per-location counts from Chapter 3, Table 10 (FT-01, FT-05) and Table 11.
- **Q2:** say "no active indication at the moment the stop starts", and say 20 m is a straight-line distance.
- **Q3 and settings:** add route tolerance, sync interval T, stop detection values, terminal zone, the manual +1 window and the new-spot distance to the parameter list.
- **Q4:** describe both directions, the two route lines, automatic direction for jeepneys and the passenger's direction choice.
- **Q5, Q5b, Q5c:** say how stops are produced in the test runs, whether there is a baseline run, that passengers are teammates and volunteers (with consent), that several scenarios run in one trip with a scenario marker, and the number of repetitions (3 proposed). Chapter 3 currently says the development team runs the tests and each run follows one scenario.
- **Q6, Q6b, Q6c, Q6f:** say stops are detected automatically from GPS, terminal stops are excluded, and a pickup stop is a roadside stop where someone boarded. Confirm that stops where nobody boarded are not counted.
- **Q6d, Q6e:** describe automatic on-board counting and the manual +1 for non-app passengers.
- **Q7, Q7b:** add admin, login, stop logging, CSV export and the in-app SUS form to Table 5; three user types.
- **Q8:** reword the privacy statement for anonymous and account passengers, and say what an account is for.
- **Q9:** state that the advice counts every waiting passenger ahead, with no limit.
- **Q10:** confirm 20 m and 5 min, give T, and say settings are locked during the formal evaluation.
- **Q11, Q11b, Q11c:** describe how a pickup is detected, including tracking a passenger's position until the pickup is decided, the confidence levels, and the move-spot confirmation.
- **Q12:** describe the driver view (route-ordered list, count, pins).
- **Q13:** give the retention periods.
- **Q14, Q14b:** say route geometry is imported from a file (or comes from OSRM), as two lines.
- **Q15:** SUS above 68 is above average, exactly 68 is average. Also fix the small inconsistencies: Chapter 1 rating labels versus Table 15, Chapter 2 lists fewer interaction-capability sub-characteristics than Table 13, and the typo "zero de'and" in the JeePS section.

---

## 14. Glossary

- **Indication:** one passenger's "I am waiting here" record.
- **Active:** refreshed within the activity window and not closed.
- **s(x):** position along a route line, in meters from its start (Eq 3). **s(j):** the same for jeepney j.
- **tau:** the largest distance from the route line that still counts as on it.
- **T:** the interval at which phones send and refresh data.
- **N_ahead:** active waiting passengers on the jeepney's line at or beyond s(j) (Eq 6).
- **Pickup stop:** a roadside stop, outside terminal zones, where someone boarded.
- **Zero demand stop:** a pickup stop where no indication was active within the distance threshold when it started.
- **Z:** the count of zero demand stops. **t-bar:** average pickup stop duration. **STA:** Z x t-bar (Eq 8).
- **Scenario marker:** a researcher's start and end tap that tags a stretch of a trip with S1 to S5.
- **Record-only run:** advice hidden, the system only records. **Advice run:** the driver follows STOP/CONTINUE.
- **SUS:** System Usability Scale, 0 to 100 (Eq 9); 68 is the usual average.

---

## 15. Decision log

| # | Topic | Decision | Status |
|---|---|---|---|
| Q1 | Pickup location | The spot where the passenger presses "waiting"; each press its own location. | Decided. Classmates confirm. |
| Q2 | Zero demand rule | No indication active at the stop's start, same line, within 20 m straight-line. | Working rule. Classmates confirm. |
| Q3 | Off-route passenger | Rejected with a message. Tolerance 30 m initially. | Decided. Classmates name the value. |
| Q4, Q4b, Q4c | Direction | Both directions; jeepney direction automatic from GPS; passenger direction suggested then confirmed by the passenger. | Decided. |
| Q5 | Test environment and modes | Real drivers on the real route (adviser). Record-only baseline plus advice run recommended. | Adviser and classmates decide the baseline. |
| Q5b | Scenario passengers | Teammates and recruited volunteers. | Decided. Classmates confirm. |
| Q5c | Test layout | All five scenarios per one-way trip with a scenario marker; 3 repetitions. | Decided. Classmates and adviser confirm. |
| Q6 | Stop detection | Automatic from GPS, on the driver's phone. | Decided. |
| Q6b | Pickup stop and type | Type from boarding events (up = pickup, down = drop-off, none = not a pickup). | Working rule. Classmates confirm. |
| Q6c | Terminal stops | Excluded from Z; zone radius is a setting. | Decided. |
| Q6d | Automatic on-board count | Goes up automatically when a waiting passenger is picked up; driver can undo. | Decided. |
| Q6e | Counting boardings | Field tests fully automatic; real use adds manual +1 for non-app passengers, 90 s window. | Decided. |
| Q6f | What counts as a pickup stop | Only stops where someone boarded. | Decided. Classmates confirm against the paper's definition. |
| Q7, Q7b | Extra features | Keep admin, login, stop logging, CSV export and the in-app SUS form. | Decided. |
| Q8 | Passenger privacy | Anonymous or account. | Decided. Classmates reword. |
| Q9 | Lookahead | No limit. | Decided. |
| Q10 | Settings | Paper values (20 m, 5 min); lock once the formal evaluation starts. | Decided. |
| Q11 | Picked up by another jeepney | Indication disappears from every driver; detected by phone movement or travelling together (30 to 60 s), with a button backup. | Decided. Classmates approve tracking. |
| Q11b | New press from a new spot | Confirm the move; replace the old pin. | Decided. |
| Q11c | Detection levels | Confirmed, probable, uncertain; "Did you board?" prompt as last fallback. | Decided. |
| Q12 | Driver view | Route-ordered list with distance, total count and pins. | Decided. |
| Q13 | Retention | Keep during the study; delete personal data after; delete passenger tracks soon after pickup is decided. | Decided. Classmates give periods. |
| Q14, Q14b | Route | Two route lines, one per direction. | Decided. |
| Q15 | SUS wording | Above 68 is above average; exactly 68 is average. | Decided. |
| Q16 | Hosting | VS Code port forwarding while building; a host with SSL before the field tests. | Decided. |
| Q-D | Setting values | Calibrate in a pilot drive on day 5, then freeze and lock. | Decided. |
| Schedule | Timeline | 4 pre-sprint days, day 5 in-house testing and pilot drive, day 6 field testing. | Decided. |
