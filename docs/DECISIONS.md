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
| Motion | Loosened: page transitions, pulsing live rings and dots, loading shimmer are allowed | Decided |
| ETA | Not added: the paper promises distance with an error bound, not time. Confirmed by Patrick, Dec 19 2026 | Decided |

## Dec 15 2026: design guide removed (Patrick: "The guide conflicts with the UI I want. Lets delete that.")
| Topic | Decision | Status |
|---|---|---|
| docs/DESIGN.md | Deleted. Its "system fonts only, flat, no shadows" rules made the site look plain. The Look and feel row above (Dec 15 revamp) is superseded | Decided |
| New look | Own font Plus Jakarta Sans (OFL, public/fonts, 27 KB, preloaded, font-display swap), gradient main buttons and hero cards with soft coloured shadows, raised white chips for choices, cards without hard outlines. Brand teal kept; violet for the driver tile and line 2 | Decided |
| Still kept | Fast on low-end phones: one CSS file, one font file, no CSS/JS frameworks, no images; same colour = same meaning (green ok, amber warning, red danger); every press shows a result; reduced motion turns animation off; Tagalog strings in lang/fil.json; Patrick's `//12102026 pat` blocks are edited only with an ai marker and a DECISIONS row | Decided |

## Dec 19 2026: motion batch from reference lists (Patrick: "build those six")
| Topic | Decision | Status |
|---|---|---|
| Hold to confirm | Cancel waiting (commuter), End stop (driver backup) and End run (admin) act only after a 0.8 s hold; a short tap shakes the "Hold to ..." hint. Fill is drawn by JS so it also shows with reduced motion. Privacy text now says "hold Cancel waiting" | Decided |
| Button to progress | "I am waiting here" shows Finding your location → Sending → tick + "Drivers can see you" (green) or "Saved on your phone" (amber, offline) inside the button; on error it shakes back | Decided |
| Sliding pill | Every .seg switch (direction, Log in / Create account, Commuter / Driver) has one white chip that glides to the choice. Without JS the old static chip shows | Decided |
| Number pop-in | Driver on-board count slides in from below (+) or above (-); the commuter's "Next jeepney" distance pops in when a different jeepney becomes the next one | Decided |
| List reveal | Loading bars look like rows (two lines); the real rows fade in over them on the first load (commuter jeepney list, driver waiting list) | Decided |
| Error shake | Fields marked wrong by the server, fields the browser refuses (empty required) and full/0 on the driver counter shake once | Decided |
| Not taken | Hover effects, 3D/velocity tilt, magnetic button, confetti, gooey/liquid effects, shimmer text, search expand, dropdown morph: no hover on phones, or decoration that costs low-end phones | Decided |

## Dec 19 2026: redesign as a ride app (Patrick: "It does not look like a transpo app." then "Do everything needed.")
| Topic | Decision | Status |
|---|---|---|
| Direction | Familiar ride-app pattern done properly: the map is the screen and one panel answers "how far is my jeepney?". Quality bar Angkas (overall feel), Grab, Google Maps transit, Sakay.ph; PASIJODA keeps its own colour and mark. Chosen after two rounds of other directions (signboard, terminal board, route ruler, line diagram). Must not feel playful/kitsch, corporate, techy or busy. Brief in PRODUCT.md and .impeccable/surfaces | Decided |
| Look | Supersedes the Dec 15 look: flat surfaces, no gradients, soft shadow only on things floating over the map. One brand teal (#007A6D day, #2BC4B0 night) for actions; green/amber/red only for state. Font Figtree (OFL, 20 KB, public/fonts) replaces Plus Jakarta Sans. app.css rewritten as one token set (old three layers removed) | Decided |
| Commuter screen | Full-screen map; status chips float on it; bottom panel with line badge, plate, one big distance, "±error · updated N s ago", the next-after jeepney ("Then ..."), direction switch and the main button; jeepney list folded under "Jeepneys on the route"; locate button floats above the panel. All element ids and behaviour unchanged | Decided |
| Day / night | Commuter, driver, start, login and survey screens follow the clock (dark 6 pm - 6 am) like the driver screen already did; "Dark / light screen" in the menu overrides it for 12 hours. Admin stays light | Decided |
| Route lines on maps | Line 1 solid, line 2 dashed on top, both with a light outline, so the two directions stay apart where they share a road; colours come from the stylesheet (brighter at night) | Decided |
| Driver banner | Working rule (display only): a STOP advice for a passenger farther than 150 m shows as "PASSENGER AHEAD · N m. Get ready to stop."; the full STOP look (and its double buzz) appears within 150 m. The recommendation and rec_shown in the study data stay STOP. 150 m to be tuned in the pilot. Confirmed by Patrick, Dec 19 2026 | Decided |
| Accessibility | Every page has one main heading (visible on the start screen, hidden elsewhere); login heading no longer repeats "Log in"; reduced motion keeps short fades for state changes instead of removing all feedback; map credit text 11 px | Decided |
| Commuter first poll | Bug fix: the first data request waits for the first GPS fix (or asks again as soon as it arrives), so the screen no longer says "Allow location" while location is being found | Decided |
| Old positions | The big distance no longer turns green for a jeepney whose position is old; it shows in grey with an amber "Old position" tag, and with "~" when the error range is larger than the distance. "Almost here!" no longer fires on an old position; it fires again once the jeepney reports a fresh position (Patrick, Dec 19 2026) | Decided |
| Driver screen layout | The three number tiles are gone: free seats sit under the counter, "waiting ahead" and "on the route" in one line; the waiting list moved above the map. Banner strengths: CONTINUE compact and grey, PASSENGER AHEAD white with a teal border, STOP the only filled block | Decided |
| Desktop and laptop | Start screen: role choice left, live route map right from 1024 px (read-only, the map library loads only on wide screens). Driver: controls in a 440 px left panel, map fills the rest from 1024 px (phone and dashboard layouts unchanged). Admin content capped at 1240 px, number fields 240 px. Login/register centred on tall screens. My account: "My jeepney" and "Change password" side by side from 900 px (wrapper markup only inside Patrick's Account block, marked 19122026 ai). Calibration run selector labelled. "Loading map..." shows until map tiles arrive | Decided |
| Phone fixes | Commuter: the first-visit guide is a one-line "New here? How it works" tip under the button (the old box pushed the button out of view at 360 px); the direction switch hides while waiting and the waiting card names the direction; the idle helper sentence is gone. Logo link and password Show at 44 px. Admin: Administrators table stacks on phones; dashboard map labels show on tap (plate only) below 600 px; calibration run selector takes a full row on phones | Decided |
| Tagalog | Optional (Patrick, Dec 19): no more translation work unless asked; new text stays wrapped in __() | Decided |
| Checks before freeze | Colour contrast: every text and icon pair passes WCAG AA in day and night (lowest 5.24:1, white on teal). Page load on a slow-4G, 4x slower-CPU phone profile: start about 1.1 s, commuter map about 1.6 s (docs/HOSTING.md: turn on compression). Fold-out arrows and info marks are drawn icons now; the night route-line outline is the --casing colour | Decided |
| Motion everywhere | Every tappable control answers a press: round and small controls squeeze (header buttons, map buttons, logo, password Show, direction options, checkboxes), list-style rows tint (menu items, admin side links), fold-out headings dim. Things that open now move: the account menu grows from its button, fold-outs ease in, the admin phone menu slides in, the dark/light switch cross-fades, the Online chip eases in a new state. All of it turns into a short fade or nothing with reduced motion | Decided |
| Commuter panel fold | Phones: drag the handle down or tap it to fold the panel to the next jeepney and the main button (more map), drag up or tap to open; a flick decides over the position; keyboard Enter works; it stays folded while the content changes. Laptops keep the floating panel without a handle | Decided |
| Mobile consistency | Log in is in the account menu on every page (it was a header link on some). Driver: moon is a round header-style button, status chips look like the commuter's, both cards use the same heading, the counts sit inside the counter card, the list heading is "Next passengers", the empty message lines up, "Position updated" on both screens. Main form buttons are full width with an icon (register, driver register, account, privacy, survey). Phone heights use dvh (follows the browser bar), header respects the notch in landscape, the browser bar colour follows PASIJODA's night mode | Decided |
| Lighter type | Patrick found the font too thick. Kept Figtree (option B of four compared: Figtree heavy, Figtree light, Inter, DM Sans) at lighter weights: headings and the commuter distance 600, labels 600, buttons 500, quiet text 500, body 400. Driver banner word (900) and on-board count (800) stay heavy for reading at arm's length | Decided |
| Start screen on phones | The phone start screen was empty below the choices. Now: title, then a live route strip (the route drawn from the route data, end names from the line names, a dot per jeepney now, "N jeepneys on the route now" or "No jeepney is on the route right now", refreshed every 15 s), then Commuter and Driver low on the screen where the thumb reaches. Drawn without the map library, so phones still download no map. Laptops keep the live map | Decided |
| Start screen map on phones | The route drawing looked like a scribble (no streets, striped overlapping lines, empty space on tall phones). Patrick chose a real mini map instead: the same live map as on laptops, fixed (no dragging or zooming, the page scrolls over it), filling the card at any phone height. This reverses "phones never load the map on the start screen": phones now load the map library (about 45 KB compressed) and 2-9 map tiles there, which the commuter screen opened next reuses | Decided |
| Motion gaps filled | From an opportunity sweep (Emil's rules: reject frequent, decorative or slow motion): cards that appear in the commuter panel (waiting card, consent, GPS help, "Did you get on?") and the driver's automatic +1 note fade up 6 px in 220 ms instead of popping in; survey statements slide in from the right on Next and from the left on Back (the script already set these classes, the styles were missing); "I was picked up" shows Sending then a tick like "I am waiting here", and Cancel hides at once; laptop-only hover for the round header buttons, map button, direction options and fold-out headings. Not added on purpose: motion on live numbers and lists, more motion on the driver STOP banner, hover lifts, sliding page changes, more chart motion | Decided |
| Skill review fixes | Emil's interrupt-ui, gestures and mobile-native reviews, Dec 19 2026. Interrupting: hold fill eases back on early release and a new press continues from there; fast number changes update in place; menus close on Escape (focus returns) and on a tap elsewhere; the panel can be grabbed mid-movement. Panel: iOS sheet curve 500ms, 220ms snap-back when the state did not change, flick threshold 0.11 px/ms, 44px handle touch area, the locate button moves with the panel. Phone: no tap flash, no double-tap delay, control labels not selectable, every hover rule mouse-only, no pull-to-refresh on the commuter and driver screens, 16px admin text areas on touch, keyboard resizes the layout, locate button clear of the landscape notch, manifest theme colour matches the white header, no autocorrect on plate fields. Not verifiable without a real phone: tap flash, sticky hover, pull-to-refresh, keyboard resize, notch | Done |

## Dec 20 2026: consistency batch (approved by Patrick)
| Topic | Decision | Status |
|---|---|---|
| Language | English only. Tagalog removed (dictionary, switch, cookie). Supersedes Q17 and the Dec 19 Tagalog row | Decided |
| Night mode | On every screen, admin and error pages included. Supersedes "Admin stays light" (Dec 19) | Decided |
| Role name | The role is "Commuter" on every screen; "passenger" is for people waiting or on board. Stored values stay "passenger" | Decided |
| Admin headings | Same words as the menu. Save in table rows is grey; the green button is the page's main action | Decided |
| Privacy page | Reads the retention days and the activity window from Settings, and says a pin can stay after the page is closed | Decided; wording still to be confirmed by classmates |
