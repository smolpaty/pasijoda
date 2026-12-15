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

## Dec 15 2026: revamp (approved by Patrick)
| Topic | Decision | Status |
|---|---|---|
| Q17 language | Revisited 15 Dec 2026: Tagalog for the start, commuter and driver screens only (lang/fil.json, switch in the menu and on the start screen, cookie ps_lang). Admin, login and server error messages stay English. Wording needs a native-speaker check | Decided |
| Q18 driver use | Drivers use the phone both while moving and while stopped | Decided |
| Q19 / Q20 devices | Participant and admin devices are low-to-mid range | Decided |
| Q21 safety | Driver distraction and safety are out of scope | Decided |
| Driver approval | Self-registered drivers start unapproved and cannot drive until the admin approves (Admin > Drivers). Changing the plate sets unapproved again; the same plate does not. Admin-created drivers are approved. Existing accounts stay approved (migration default) | Decided |
| Plates | Jeepney is found by normalized plate (Vehicle::plateKey, ignores case/space/dash). The admin sees "Same jeepney as another driver" when two drivers share one | Decided |
| Deleting a jeepney | Refused while it has study data (stop logs, runs, on-board taps, GPS positions); export or clear first on Data & admins. An empty jeepney can be deleted and its drivers are unassigned | Decided |
| Look and feel | Teal-green, no navy, no yellow, calm by default, icon + colour + short words, press/sending/result feedback, no sound. See DESIGN.md | Decided |
| Leaflet | Served locally from public/vendor/leaflet (scripts/get-leaflet.ps1), unpkg is the fallback | Decided |
| Superseded Patrick edits | Patrick approved revamping the whole UI. The `//12102026 pat` theme blocks in public/css/app.css and the restyled views were replaced by the new design system; his logic edits (register, vehicle, Account) are kept | Decided |
| UI polish | Approved scope: cleanup, Needs you card, offline chip, GPS help, form helpers, one-shot micro-feedback. Skipped: undo countdown bar (no undo window in code), map pin drop. Ideas not approved: empty states, first-time hint, install prompt, text size toggle, confirmation screen, table search, favicon, screen-awake icon | Decided |
| Hosting | Not decided. VSCode port forwarding while building; a PHP + MySQL host with SSL for the field day. Vercel is not recommended (no persistent files, needs a community PHP runtime, Hobby is non-commercial) | Open |

## Dec 15 2026: safety, screens and motion batch (Patrick: "I like ALL", then "yes" to loosening the motion rules)
| Topic | Decision | Status |
|---|---|---|
| SUS integrity | One response per phone (device token from the browser + cookie) and per account; POST limited to 5 a minute; the admin can exclude a response (kept in the list, left out of the means and chart). Statements stay in the standard English wording | Decided |
| SUS form | One statement per screen with word labels (Strongly disagree ... Strongly agree), progress bar, auto-advance after an answer. Works as one long form without JavaScript | Decided |
| Consent | Before the first "I am waiting" on a phone, a short notice with "I agree" (remembered on the phone) and a /privacy page. Wording is a draft from PRIVACY_DATA.md; classmates confirm | Working rule |
| Login limit | 5 wrong passwords per email and IP, then a wait of up to 60 s; registration 5 a minute per IP | Decided |
| Error pages | Styled 403, 404, 419, 429, 500, 503 pages (standalone layout, English) | Decided |
| UI-2 Account role | Role shown as a badge (edit inside Patrick's Account block, marked 15122026 ai) | Decided |
| Commuter screen | "Almost here!" alert at 200 m while waiting (once per approach, reset beyond 300 m, not for full jeepneys); waiting card with timer; Show me button; list split into "coming your way" and a fold for the rest; first-time 3-step guide; a GPS fix from the last 10 s is used when tapping "I am waiting" | Decided |
| Driver screen | Landscape layout (banner left, counter right) on short landscape screens; "PARA in N m" bar in the STOP banner; night mode automatic 6 pm - 6 am, a tap overrides it for 12 hours; a logged-out driver is sent to login and back | Decided |
| Admin | Live map on the dashboard (10 s polling, jeepneys drawn above waiting pins); zero demand % charts by run and scenario on Stop logs; SUS score spread with the benchmark line | Decided |
| Motion | Loosened: page transitions, pulsing live rings and dots, loading shimmer are allowed (DESIGN.md, Motion) | Decided |
| ETA | Not added: the paper promises distance with an error bound, not time. Classmates decide | Open |
