# DECISIONS
Source: PLAN.md section 15 (v2, Nov 26 2026). Status words: Decided (Patrick), Working rule (classmates must confirm), Initial value (tune in pilot).

| ID | Topic | Decision | Status |
|---|---|---|---|
| Q1 | Pickup location | Spot where passenger presses "waiting"; each press its own location | Decided; classmates confirm |
| Q2 | Zero demand rule | No indication active at stop start, same line, within 20 m straight-line | Working rule |
| Q3 | Off-route passenger | Rejected with message; tolerance 30 m initially | Decided; classmates name value |
| Q4-4c | Direction | Both directions; jeepney direction from GPS; passenger suggests then confirms | Decided |
| Q5 | Test setup | Real drivers on real route (adviser); record-only baseline + advice run recommended | Adviser/classmates decide baseline |
| Q5b | Scenario passengers | Teammates and volunteers | Decided; classmates confirm |
| Q5c | Test layout | 5 scenarios per one-way trip with scenario marker; 3 repetitions | Decided; classmates/adviser confirm |
| Q6 | Stop detection | Automatic from GPS on driver's phone | Decided |
| Q6b | Stop type | From boarding events (up = pickup, down = drop-off, none = not pickup) | Working rule |
| Q6c | Terminal stops | Excluded from Z; zone radius is a setting | Decided |
| Q6d | Auto on-board count | +1 automatically when a waiting passenger is picked up; driver can undo | Decided |
| Q6e | Boarding counting | Field tests automatic; real use adds manual +1, 90 s window | Decided |
| Q6f | Pickup stop | Only stops where someone boarded | Decided; classmates confirm |
| Q7 | Extra features | Keep admin, login, stop logging, CSV export, in-app SUS | Decided |
| Q8 | Privacy | Anonymous or account | Decided; classmates reword |
| Q9 | Lookahead | No limit | Decided |
| Q10 | Settings | 20 m, 5 min; lock once formal evaluation starts | Decided |
| Q11 | Picked up by other jeepney | Indication closes for all drivers; moved-away or travel-together (30-60 s) + button | Decided; classmates approve tracking |
| Q11b | New spot press | Confirm move, replace old pin | Decided |
| Q11c | Detection levels | Confirmed / probable / uncertain; "Did you board?" fallback | Decided |
| Q12 | Driver view | Route-ordered list with distance, total count, pins | Decided |
| Q13 | Retention | Keep during study; delete personal data after; tracks deleted soon after pickup decided | Decided; classmates give periods |
| Q14 | Route | Two route lines, one per direction | Decided |
| Q15 | SUS wording | Above 68 above average; exactly 68 average | Decided |
| Q16 | Hosting | VSCode port forwarding while building; SSL host before field tests | Decided |
| Q-D | Setting values | Calibrate in pilot drive day 5, then freeze and lock | Decided |

## Open: waiting on classmates / adviser
| Item | Needed | Default meanwhile |
|---|---|---|
| Confirm Q2, Q6b, Q6f definitions | Classmates | Use as written |
| Baseline (record-only) run | Adviser + classmates | Build both modes |
| Q5b, Q5c confirm; consent for volunteers | Classmates | Use as written |
| Q8 privacy wording; Q11 tracking approval; Q13 periods | Classmates | Use as written; periods unset |
| Value of tau; new settings (terminal radius etc.) | Classmates / pilot | Initial values in PLAN 8.2 |
| Two route files (GeoJSON, one per direction) | Classmates or geojson.io | Current imported route stays |
| Hosting with SSL | Patrick | VSCode port forwarding |
| Paper edits (PLAN section 13) | Classmates | Not our job |

Resolved since PLAN: composer.json and .env.example are in the repo.

## Working rules added in the Dec 10 implementation (classmates to confirm)
| Topic | Rule | Status |
|---|---|---|
| Expiry | Checked on every read (lazy). Closing time = last seen + activity window. Cron is cleanup only | Working rule |
| Zero demand | At stop start t0: indications active at t0 (created <= t0, not closed or closed after t0), same line, within distance_threshold_m, straight-line. Only pickup stops (a +1 within stop start to end + manual window) outside terminal zones count in Z and in the percentage | Working rule (Q2, Q6b, Q6c, Q6f) |
| Stop times | Stop start is back-dated to when stillness began; reported after stop_min_s | Working rule |
| Travel together | Confirms a pickup without requiring an on-board +1 (PLAN 7.1 required one) | Deviation, Working rule |
| Automatic +1 | A confirmed pickup adds +1 on board (idempotent, source auto); driver can undo; undo does not reopen the indication | Decided (Q6d) |
| Indication link | detection_radius_m (40 m) links a stop to indications for pickup detection (new setting) | Initial value |
| Direction | Jeepney line from GPS movement (position increasing on a line); passenger direction suggested, passenger choice wins; other-direction jeepneys show no distance | Decided (Q4) |
| Record mode | A run in record mode hides advice from the driver; the recommendation is still computed and stored with each stop | Working rule (Q5) |
| Route loop | The existing single loop is split at its turnaround into two lines; replace with real one-direction files when available | Working rule (Q14) |
| Test names | FT-01..09 and S1..S5 tables are not available to the AI; tests are named by rule | Open |

## Privacy (Q8, Q13)
See PRIVACY_DATA.md: what is stored per passenger, retention values, and the `pickup:anonymize-passengers` command for after the study.
