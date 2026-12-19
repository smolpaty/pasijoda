# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users
- **Commuters** on the Bayan ⇄ Paliparan jeepney route in Dasmariñas, Cavite. They stand at the roadside, often in strong sun or rain, holding a bag or umbrella in one hand, glancing between the road and the phone. Job: tell the jeepneys "I am waiting here", see how far the next jeepney coming their way is, and confirm when they boarded. No account needed (guest by default).
- **Drivers** of the test jeepneys. The phone is mounted in the cab, portrait or landscape, used both while moving and while stopped, day and night. Job: know at a glance whether to stop for someone ahead or keep going, and keep the on-board passenger count right with one tap.
- **Admin / study team** (the student researchers). Laptop or phone during field tests. Job: set up the route, jeepneys and drivers, run test runs and scenarios, watch the live map, and export the study data and SUS results.

## Product Purpose
A jeepney on this route has no fixed stops; drivers stop wherever someone might be waiting, and many of those stops are for nobody. PASIJODA lets waiting commuters mark where they are, so the driver stops where people are actually waiting and skips the rest. Success is measured by the thesis: fewer zero-demand stops (Z and its percentage of pickup stops), stop time avoided, the functional tests and scenarios, a SUS score compared with 68, and an ISO/IEC 25010 expert review.

## Positioning
Built for one real jeepney route, not generic transit: demand comes from commuters pressing "waiting" at the roadside, distances are measured along the actual route line per direction, and the driver gets one STOP / CONTINUE answer from that demand. It is a thesis prototype that must look and behave like a real public service, so testers and the panel judge it as one. It must never claim a launch, partners or results it does not have.

## Operating Context
- Field tests with real drivers on the real route; scenario runs (S1–S5) marked by the study team; record-only runs where the driver's advice is hidden.
- Low-to-mid range Android phones, mobile data that drops out, outdoor glare, night driving.
- Settings are calibrated in the pilot drive and then frozen; the UI is frozen before the formal SUS evaluation.
- Rules, open questions and classmate confirmations live in `docs/DECISIONS.md` and `docs/PLAN.md`; the thesis paper is the specification.

## Capabilities and Constraints
- Two route lines, one per direction ("Toward Bayan", "Toward Paliparan"); jeepney direction comes from GPS movement; the commuter may pick a direction or leave it on Auto.
- Commuter: I am waiting here, I was picked up, Cancel waiting (hold to confirm), "Did you board?" prompt, "Almost here!" alert at 200 m, offline queue, first-visit guide, consent notice before the first wait, privacy page.
- Driver: STOP / CONTINUE banner from the recommendation (the rule and what the study records must not change through UI work), on-board counter with automatic +1 and undo, waiting passengers ahead in route order, automatic stop detection with manual backup, night mode, landscape layout. Driver accounts need admin approval.
- Admin: dashboard with live map, route import, jeepneys, drivers, settings (lockable), test runs and scenarios, stop logs with charts, calibration, SUS results, data export.
- Distances are estimates with an error bound; there is no ETA (the paper promises distance, not time).
- Stack: Laravel + Blade, one CSS file, one font file, plain JavaScript, Leaflet served locally, no CSS or JS frameworks, no images. Must stay fast on low-end phones.
- Languages: English by default with a Tagalog switch for the start, commuter and driver screens (lang/fil.json; needs a native-speaker check). Admin, login and server errors stay English.

## Brand Commitments
- The name **PASIJODA** must stay. Colours, logo and typography are open for the redesign (decided 2026-12-19).
- Same colour = same meaning everywhere (ok / warning / danger); every press shows a result; no sound.
- Standing preference (2026-12-19): PASIJODA should feel like a polished Philippine ride app, the familiar map-first pattern done at full craft. Quality bar: Angkas (its overall feel), Grab, Google Maps transit and Sakay.ph. PASIJODA keeps its own colour and mark; never Angkas's or Grab's branding.
- Must not feel: playful or jeepney kitsch, corporate or bank-like, techy or a dark dashboard, or busy.
- Light by day and dark at night for commuters as well as drivers (field tests run in both).

## Evidence on Hand
- Real route geometry for both lines (admin route import), real plates of the test jeepneys, real study data in the database. No testimonials, user counts, partner logos or press exist; do not invent them.

## Product Principles
1. One glance answers the question: how far is my jeepney (commuter); stop or go (driver).
2. Honest data: show how old and how exact a position is; never present an estimate as certain.
3. Works in the street: sunlight, one hand, bad signal, cheap phone.
4. The study stays valid: UI changes never alter what is recommended or recorded.
5. Local and specific: it is a Dasmariñas jeepney route, not a generic transit app.

## Accessibility & Inclusion
WCAG AA contrast and touch targets of at least 44 px; colour is never the only signal; reduced-motion users get the end state; works with the phone's larger text setting; plain words in English and Tagalog.
