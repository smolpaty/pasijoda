---
version: 1
slug: "resources-views-passenger-blade-php"
primary_target: "resources/views/passenger.blade.php"
related_targets: ["resources/views/driver.blade.php","resources/views/home.blade.php"]
---

## Surface
Commuter map screen (resources/views/passenger.blade.php, public/js/passenger.js), with the driver screen, start screen and login sharing the same system. Mode: Operate. Phone first, one hand, outdoors.

## Job
At the roadside: see how far the next jeepney coming my way is, say "I am waiting here", know drivers can see me, confirm I boarded. Driver: stop or go at a glance.

## Constraints
PRODUCT.md (study logic unchanged, low-end phones, one CSS file, one font file, Tagalog strings, same colour = same meaning, hold to confirm, light by day / dark at night).

## Direction contract
THESIS: The map is the screen and one panel answers "how far is my jeepney?", the way Angkas, Grab and Google Maps transit work, executed at their craft level with PASIJODA's own colour. It refuses the stacked-card dashboard, gradient hero boxes and status-chip clutter of the old look.

OWN-WORLD: Flat surfaces, no gradients. White sheet and header on a full-bleed map by day; near-black (#0F1716) surfaces at night. PASIJODA teal (#007A6D, night #2BC4B0) is the one action and brand colour; line colours stay teal (line 1) and violet (line 2) as round letter badges. Ok green, amber warning and red danger only for state. Figtree throughout, tabular numerals; one big distance number per screen. Soft offset shadows only on things floating over the map. 16 px radius sheet, 14 px buttons, 999 px pills.

STORY: The commuter opens the page and sees the route map full screen with the next jeepney's distance in the sheet; taps "I am waiting here", watches it confirm inside the button, then the sheet shows a live waiting timer, the next jeepney closing in, "I was picked up" and a hold-to-cancel.

FIRST VIEWPORT: 56 px white header (mark + PASIJODA, one live/offline pill, menu). Map fills the rest of the screen. Bottom sheet (max 62% height): grab handle; row 1 = line badge, plate, big distance "350 m" right-aligned, under it "±40 m · 8 s ago · 9/18"; row 2 = "Then TEST 0001 · 1.2 km"; direction segmented control (Auto / To Bayan / To Paliparan); full-width primary button "I am waiting here". Locate button floats on the map just above the sheet's top right.

FORM: Category standard (the canon card), played straight; chosen on the familiar path after two rolls, craft bar Angkas, Grab, Google Maps transit, Sakay.ph. Path: canon (familiar), picked on the decision page after two re-rolls.

FINISH: "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"

## Open decisions
- Driver banner: "Passenger ahead · N m" while farther than 150 m, full STOP within 150 m (same recommendation; working rule, classmates confirm).
- Barangay stop names for a line diagram are not available; the real map stays the main view.

## Adaptations (finish review, 2026-12-19)
- Seat count ("9/18") is not in the commuter data (PickupService sends only `full`), so the line under the distance shows error range, age and "Full"; adding seats would change what the server sends commuters, which is out of UI scope.
- One status chip (online/offline) floats on the map instead of sitting in the header, because the header is shared by every screen; the commuter's own GPS accuracy moved into the panel as small text.
- Laptop width: the panel floats at the left over a full-height map.
