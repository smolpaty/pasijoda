# DESIGN
How PASIJODA looks and behaves. Follow this for every UI change. Source of truth for values: public/css/app.css (tokens at the top). Approved by Patrick on 2026-12-15 (replaces the old look entirely).

## Principle
Calm by default, loud only when the user must act. Same colour = same meaning on every page. Icon + colour + short words, so people who read little still understand. English by default; Tagalog on the start, commuter and driver screens (DECISIONS D-Q17).

## Users and devices (Decided, DECISIONS Q18-Q21)
- Commuters, drivers and admins use low-to-mid range phones. Drivers use the phone while moving and while stopped.
- Driver distraction and safety are out of scope.
- Therefore: one CSS file, system fonts, flat colours, no images, no web fonts, no animation libraries, no heavy shadows.

## Colour (CSS variables)
| Token | Value | Meaning |
|---|---|---|
| --brand | #0b6b63 | Teal-green. Main actions, links, the app identity, jeepney line 1 |
| --brand-d | #084f49 | Pressed or darker brand |
| --bg / --card | #f4f8f7 / #ffffff | Page / card |
| --ink / --muted | #10312d / #486560 | Text / secondary text |
| --line / --soft | #cde0dc / #e0f0ed | Borders / calm fill |
| --ok | green family | Success, approved, active |
| --warn | amber-brown family | Needs attention, pending, not urgent |
| --bad | red family | Error, destructive, danger |
| --line2 | #6a4fb3 | Jeepney line 2 on maps only |
Rules: no navy (looks like Facebook), no yellow (distracting, over-emphasised). Text on any fill must stay at least 4.5:1 contrast. Night mode (`html.night`, driver screen only) swaps the tokens; do not hard-code colours in views.

## Shape, spacing, type
- Radius: --r 14px (cards, buttons), --r-s 10px (small), --r-l 22px (banners), pills for badges.
- Border: 2px solid --line. Shadow only on the open menu.
- Touch target: at least 52px (--tap); small buttons 44px. Gap 12px, card padding 14-16px.
- Type: system font stack, base 1.0625rem, small .92rem, extra small .8rem. Headings 1.45rem / 1.15rem. The driver action word is 2.4rem (STOP 3.4rem).

## Components (class names in app.css)
- Buttons `.btn`: primary solid brand. `.grey`/`.out` outline. `.danger` red outline (reversible risk), `.red` solid red (final). Sizes `.small`, `.big` (full width, 64px), `.xl` (72px). `.block` full width. States: pressed (scale .97 + darker), `.busy` (spinner, ignores taps), disabled (60% opacity).
- Forms: labels above fields, 52px fields, `.seg` segmented choice, `.check` checkbox rows, focus ring 3px.
- Cards `.card`; stat tiles `.grid.stats` (`.three` = 3 columns on the driver screen).
- Badges `.badge ok|warn|bad`; message line `.msg` (coloured only when it has text).
- Banners `.banner`: `.go` calm, `.stop` loud solid brand with octagon icon, `.warn`, `.bad`, `.rec`. Icons come from the CSS mask `--ico` on `.ico`.
- Passenger: map first, sticky bottom `.sheet` holds the main action. Driver: status row, banner, big counter in the thumb zone, backup tools in `details.backup`.
- Start screen: two `.tile`s (Commuter, Driver).
- Admin: left sidebar (`.shell` / `.side`; groups Setup, Study, Tools), drawer on phones via `#navtoggle`. Nav list in resources/views/admin/_nav.blade.php.
- Icons: resources/views/partials/icon.blade.php (`@include('partials.icon', ['ic'=>'bus','sz'=>24])`). Map pins: `PS.icon()` in common.js.

## Feedback (a press must always answer)
1. Press: button shrinks and darkens at once (120 ms).
2. Sending: wrap the click handler in `PS.busy(btn, fn, 'Sending...')`: spinner, taps ignored, label optional.
3. Result: the `.msg` line (colour + words) and, for the driver and passenger actions, a short vibration (`PS.buzz`). Vibration is an extra, never the only signal.
4. Dialogs (`confirm`) only for destructive admin actions.
5. No sound.

## Motion
Loosened 15 Dec 2026 (Patrick approved). Short (120-320 ms), and `prefers-reduced-motion` turns all of it off (CSS rule at the end of app.css; `PS.calm()` in JS).
- One-shot: press, drawer, counter bump (`PS.bump`), STOP pulse, sheet sliding up on load and buttons rising in, cards fading up one after another on load (`enter`), driver banner fade between states (`swap`), "Almost here!" sliding in (`slidein`), success tick pop on `.msg.ok` and the drawn tick on the survey thanks page, waiting pin drop (`.pin.drop`), survey statements sliding sideways with a progress bar, chart bars growing once, success fade after 4 s, Approve row flash.
- Values: `PS.roll(el, value, fmt)` counts numbers to the new value; `PS.glide(marker, latlng)` slides map pins to their new position (skipped for jumps over 1 km and on hidden pages).
- Allowed loops (cheap, CSS only): button spinner, the pulsing ring on "you" and on the next jeepney (`.pin.live`), the green live dot (`.livedot`, waiting card), and the shimmer on loading bars (`li.skel`). Nothing else loops.
- Page transitions: a short cross-fade between pages through the browser's View Transitions (`@view-transition`; Chrome and Edge, others switch normally). No libraries.

## Help, forms, tables (added 15 Dec 2026)
- Long explanations go behind `<details class="how"><summary>...</summary>` (the (i) link). Never leave a paragraph that repeats the button label.
- Passwords use `partials/password` (Show/Hide). Errors appear once under the field (`partials/error`, `.field-err`, `input.is-bad`). A view lists those keys in `@section('inline_errors', 'email,password')` so the top error box does not repeat them.
- Plates show in capitals (CSS only; the server normalizes).
- Loading state is a grey bar (`li.skel`), never the word "Loading...".
- Offline and queue state is one chip (`PS.setNet`): Online, Online - sending N, Offline - N saved.
- Location off: the driver sees the GPS OFF banner (it carries the two steps); the commuter sees the help box (`PS.gpsHelp`, `#gps-help`).
- Admin tables that hold buttons use `<table class="stack">` and `data-label` on each cell, so rows become cards below 900 px and Approve/Save never sit off-screen.
- The passenger map is capped (`.passenger #map`) so the jeepney list is visible above the bottom bar.

## Language and install (added 15 Dec 2026)
- Any text on the start, commuter or driver screen goes through `__('English text')` in Blade or `PS.t('English text', { name: value })` in JS, and gets a Tagalog entry in lang/fil.json (the English text is the key; placeholders look like `:name`). Admin pages stay English.
- The passenger page shows the nearest same-direction jeepney in big type (`.nearest`) above the map, and the direction choice as `.seg` buttons (Auto + one per route direction) in the bottom sheet.
- "Add to home screen" is `partials/install` (hidden until the browser fires beforeinstallprompt; "Not now" is remembered on the phone).
- Wake lock: `PS.keepAwake()` is safe to call repeatedly; call `PS.releaseAwake()` when the screen no longer needs to stay on.

## Performance rules
One CSS file and the JS files already listed in the layout, loaded with `?v=filemtime`. No new libraries without a decision. Leaflet is served from public/vendor/leaflet (committed; refresh with scripts/get-leaflet.ps1), else from unpkg. The commuter page stops polling while hidden unless the commuter is waiting. The service worker caches only the manifest and icon at install; CSS and JS are cached when first used.

## Checklist: adding a button or a page
1. Pick the variant by meaning: normal action = primary, secondary = outline, can lose data = danger, final and irreversible = red.
2. Put an icon only where it adds meaning; keep the label in plain words (verb first).
3. If it calls the server, wrap it in `PS.busy` and show the result in `.msg`.
4. Use tokens, never hex values, and make sure it works in night mode if it is on the driver screen.
5. Check 390 px width first, then 820 and 1280. No horizontal scrolling except wide data tables (Stop logs).
6. Keep element IDs that the JS uses; do not edit Patrick's `//12102026 pat` blocks (rule 4.6) except as DECISIONS records.
