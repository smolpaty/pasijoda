# HISTORY (read only on request)

## Seed: original save point, Nov 25 2026

THESIS SAVE POINT - November 25, 2026 (updated)
Project: PASIJODA pickup stop optimization (Laravel PWA + paper, Ch 1-3)
Reviewed: thesis.zip (141 files) vs THESIS_NG_MGA_HALIMAW.txt (first draft,
Ch 1-3; four older drafts after it were skipped)
Rules: the code follows the paper. I do not edit the paper; the classmates
do. Anything unclear goes to them (Q-list below). Code is on hold until
they answer.
Summary: code implements the 4 features and Eq 1-9 correctly. The problems
are in definitions and the evaluation setup, not the math.

=====================================================================
PART 1. PAPER PROBLEMS = QUESTIONS FOR CLASSMATES (all OPEN)
"Default" = what I use if they give no answer. Change any time.
=====================================================================
Q1  Pickup location. Ch1/Ch2: where the passenger presses "waiting", one
    passenger per location. Ch3/ERD/Tables 10-11: predefined list, snap to
    nearest, count per location. CONTRADICTION.
    My understanding (yours): the button press. Default: each indication is
    its own location (what the code does).
Q2  Zero demand stop: "no active indication within 20 m during the 5 min
    before the stop". Active at stop start, or any time in last 5 min? Straight
    line or along route?
    Default: active at stop start, straight-line.
Q3  Route tolerance (max distance from route) not defined. Rejected or
    snapped when off route?
    Default: separate setting, 30 m, reject.
Q4  Direction. Is the route run both ways? Ch2 says "direction of travel",
    never defined.
    Default: one direction only.
Q5  Test runs (Table 11): who makes the stops, does the driver follow the
    advice, "avoided" compared to what (no baseline), source and value of
    average stop duration.
Q6  Stop recording: "using GPS", drop-off/operational excluded. Who sets the
    stop type? Is a driver Start/End tap acceptable?
    Default: tap + stop type selector (pickup/drop-off/operational).
Q7  Features in code but not in Table 5: admin, login/roles (3 user types vs
    2), stop logging, CSV export, in-app SUS. Keep?
    Default: keep.
Q8  Privacy: paper says passengers anonymous; code has passenger accounts
    (name/email) + guest token. Remove registration? Token OK?
    Default: guest-only, random token.
Q9  Left to researchers (Ch2): lookahead distance, how far before a location
    the advice shows, how advice updates, grouping of nearby passengers.
    Default: 500 m, re-evaluated each sync, no grouping.
Q10 Parameters: confirm 20 m / 5 min (code: 30 m / 10 min); sync interval T
    (code 10 s); who freezes values before evaluation; lock admin edits.
Q11 Indication lifecycle: one active per passenger (replace or reject)? What
    marks "picked up" (code: everyone within 30 m when the driver ends a
    stop, whether they boarded or not)? Only cancel/expire/picked up?
Q12 Passenger-demand view: with one passenger per location, what does the
    driver see? Default: list in route order with distance + total count +
    map pins.
Q13 Data retention for indications, positions, stop logs during the study
    (code: finished indications kept 30 days; paper: deleted after study).
Q14 Route data: OSRM (paper) vs GeoJSON import (code); real route file; one
    line or two; pickup list if Q1 is predefined.
Q15 Wording that touches code: SUS benchmark "above 68" (Ch1) vs "at or
    above 68" (Ch3); rating labels Ch1 vs Table 15.
Q16 Hosting (HTTPS needed for phone GPS), PHP/MySQL versions, composer.json,
    .env.example (never the real .env).

=====================================================================
PART 2. CODE PROBLEMS (fix after the classmates answer)
=====================================================================
C1  Defaults 30 m / 10 min; paper 20 m / 5 min. Rename settings to paper
    terms (distance threshold, activity window).            [Q2,Q3,Q10]
C2  Expiry relies on a per-minute cron; demand queries do not check
    last_seen_at. FT-02 and S5 would fail. Fix: check the window on every
    read, cron = cleanup only.                              [Q10]
C3  Zero demand test is one check at Start tap, 30 m, no look-back. Change
    to the agreed rule.                                     [Q2]
C4  Demand view: driver screen has no list (only map pins + two counts). Add
    route-order list. If Q1 = predefined: also add pickup_locations table,
    snapping, per-location counts.                          [Q1,Q12]
C5  No direction handling ("ahead" = s >= s(j)). A jeepney going the other
    way sees the wrong passengers.                          [Q4]
C6  ERD has Jeepney Position and Passengers on Board entities; code keeps
    only latest values on the vehicle row. Add history tables.
C7  Offline queue covers positions and waiting only. On-board entries and
    stop start/end fail offline; queued stops must keep original timestamps.
C8  Stop log lacks stop type, scenario ID, run number. Stats page shows
    counts and STA but no zero demand percentage (Z / stops x 100).
                                                            [Q5,Q6]
C9  No way to run Table 10 / Table 11: need test mode with scripted
    positions and indications, adjustable clock (S5), automated tests
    FT-01..09 and S1..S5, log-sheet export.                 [Q5]
C10 Passenger accounts/names/emails vs anonymity.           [Q8]
C11 Passenger page has no screen wake lock; locked phone stops heartbeat,
    indication expires, stop counts as zero demand (inflates main result).
    GPS accuracy stored but never used to filter fixes.
C12 Settings can be changed anytime. Add a lock switch before the formal
    evaluation.                                             [Q10]
C13 Lookahead unlimited: STOP shows for a passenger kilometers ahead.
                                                            [Q9]
C14 Picked-up logic: ending a stop marks everyone within 30 m as picked up.
                                                            [Q11]
C15 Retention/purge period (30 days) vs paper.              [Q13]
C16 SUS admin view: check comparison with 68 (not yet checked).  [Q15]
C17 Parked, no effect on thesis results, do last: route rebuilt on every
    request, settings read from DB repeatedly, no rate limiting on guest
    and driver endpoints, duplicate-indication race in setWaiting, onBoard
    delta not atomic, missing composite indexes, seeded password is
    "password", service worker caches /passenger for everyone, Leaflet from
    unpkg, 10 s polling per phone.

=====================================================================
ORDER OF WORK
=====================================================================
1  Send Q1-Q16 to classmates; wait for answers.
2  C1, C2, C3, C13, C14 (definitions, settings, expiry)
3  C4, C5 (demand list, direction)
4  C6, C7, C8 (history, offline queue, stop log fields, percentage)
5  C9 (test mode + automated tests)
6  C10, C11, C12, C15, C16
7  C17
8  Freeze settings, run the formal evaluation

Needed from classmates/you: answers to Q1-Q16, real route file, hosting
details, composer.json and .env.example. Not needed from you: paper edits.
## 2026-12-15 handout (before the revamp zip)
Single account. Plan: A1 backend fixes, A2 cleanup, new design system and UI on every page, docs refresh, tests. Handout of 2026-12-10 (all PLAN C1-C19 written, Laravel not yet run) is superseded; the 32 original tests passed in Patrick's run.
