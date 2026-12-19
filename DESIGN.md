---
name: PASIJODA
description: Jeepney pickup app for the Bayan - Paliparan route. Map first, one panel, one brand colour; light by day, dark at night.
colors:
  brand-teal: "#007a6d"
  brand-teal-deep: "#005c52"
  brand-tint: "#e2f2ef"
  on-brand: "#ffffff"
  page: "#f3f5f4"
  surface: "#ffffff"
  sunken: "#eef2f1"
  ink: "#101a19"
  muted: "#4b5a58"
  line: "#dde3e1"
  ok: "#1b7a3a"
  ok-bg: "#e2f3e7"
  ok-fg: "#13602c"
  warn: "#9a5b00"
  warn-bg: "#fff1d6"
  warn-fg: "#6b3e00"
  bad: "#b3261e"
  bad-bg: "#fde8e6"
  bad-fg: "#8c1d18"
  route-line-1: "#007a6d"
  route-line-2-violet: "#6a4fb3"
  you-are-here-blue: "#1a73e8"
  night-page: "#0b1211"
  night-surface: "#141d1c"
  night-sunken: "#1c2726"
  night-ink: "#e8f1ef"
  night-muted: "#a3b5b2"
  night-line: "#2a3836"
  night-brand-teal: "#2bc4b0"
  night-brand-teal-light: "#5bd9c8"
  night-on-brand: "#04201c"
  night-ok: "#4ade80"
  night-warn: "#fbbf24"
  night-bad: "#ff8a80"
  night-route-line-2-violet: "#a78bfa"
typography:
  signal:
    fontFamily: "Figtree, system-ui, sans-serif"
    fontSize: "3.4rem"
    fontWeight: 900
    lineHeight: 1.05
    letterSpacing: "0.01em"
  display:
    fontFamily: "Figtree, system-ui, sans-serif"
    fontSize: "2.5rem"
    fontWeight: 800
    lineHeight: 1
    letterSpacing: "-0.03em"
    fontFeature: "tnum"
  headline:
    fontFamily: "Figtree, system-ui, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 800
    lineHeight: 1.2
    letterSpacing: "-0.015em"
  title:
    fontFamily: "Figtree, system-ui, sans-serif"
    fontSize: "1.1rem"
    fontWeight: 800
    lineHeight: 1.2
    letterSpacing: "-0.015em"
  body:
    fontFamily: "Figtree, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.45
    fontFeature: "tnum"
  label:
    fontFamily: "Figtree, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 700
    lineHeight: 1.45
  small:
    fontFamily: "Figtree, system-ui, sans-serif"
    fontSize: "0.9rem"
    fontWeight: 400
    lineHeight: 1.45
rounded:
  s: "10px"
  r: "14px"
  l: "20px"
  pill: "999px"
spacing:
  xs: "4px"
  s: "8px"
  m: "12px"
  pad: "16px"
  tap: "52px"
  head: "56px"
  narrow: "440px"
  maxw: "1180px"
components:
  button-primary:
    backgroundColor: "{colors.brand-teal}"
    textColor: "{colors.on-brand}"
    typography: "{typography.label}"
    rounded: "{rounded.r}"
    padding: "10px 20px"
    height: "52px"
  button-primary-hover:
    backgroundColor: "{colors.brand-teal-deep}"
  button-grey:
    backgroundColor: "{colors.sunken}"
    textColor: "{colors.ink}"
    rounded: "{rounded.r}"
    height: "52px"
  button-outline:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.brand-teal-deep}"
    rounded: "{rounded.r}"
    height: "52px"
  button-danger:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.bad-fg}"
    rounded: "{rounded.r}"
    height: "52px"
  input:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.s}"
    padding: "10px 14px"
    height: "52px"
  segmented:
    backgroundColor: "{colors.sunken}"
    textColor: "{colors.muted}"
    rounded: "{rounded.r}"
    padding: "4px"
  segmented-on:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.s}"
  badge:
    backgroundColor: "{colors.sunken}"
    textColor: "{colors.ink}"
    rounded: "{rounded.pill}"
    padding: "2px 10px"
    height: "26px"
  sheet:
    backgroundColor: "{colors.surface}"
    rounded: "{rounded.l}"
    padding: "8px 16px 16px"
  card:
    backgroundColor: "{colors.surface}"
    rounded: "{rounded.l}"
    padding: "16px"
  line-badge:
    backgroundColor: "{colors.route-line-1}"
    textColor: "{colors.on-brand}"
    rounded: "{rounded.pill}"
    size: "40px"
  banner-stop:
    backgroundColor: "{colors.brand-teal}"
    textColor: "{colors.on-brand}"
    typography: "{typography.signal}"
    rounded: "{rounded.l}"
    padding: "28px 18px"
---

# Design System: PASIJODA

## Overview
**Creative North Star: "The Map Is the Screen"**

PASIJODA follows the familiar ride-app pattern (Angkas, Grab, Google Maps transit, Sakay.ph) and aims to do it at the same level of care. The commuter screen is a full-screen map with one panel that answers one question: how far is my jeepney? The driver screen answers another: stop or go? Everything else is secondary and sits lower or folded away.

Surfaces are flat white (by day) or near-black (at night) with no gradients. One teal is the brand and the only "you can press this" colour. Green, amber and red appear only to show state. Shadows are used only for things that float over the map. Commuter, driver, start, login and survey screens switch to dark from 6 pm to 6 am (a menu item overrides this for 12 hours); admin always stays light.

The system rejects the stacked-card dashboard, gradient hero boxes, coloured glow shadows and status-chip clutter of the earlier looks, and anything playful, jeepney-kitsch, bank-like or techy.

**Key Characteristics:**
- Map full screen; one bottom panel on phones, a 400px panel floating at the left on screens 720px and wider.
- One big number per screen (the distance, the driver's on-board count, the STOP word).
- One brand teal for actions; state colours only for state.
- Figtree throughout, tabular numbers.
- Every press shows a result inside the thing pressed (progress inside the button, hold fill, shake on refusal).

## Colors
A quiet grey-green neutral set, one teal for actions and brand, and three state colours, each with a matching night value.

### Primary
- **Brand Teal** (#007a6d; night #2bc4b0): main buttons, the selected admin nav item, the STOP banner, the jeepney map pin, progress bars, focus outlines, route line 1.
- **Brand Teal Deep** (#005c52; night #5bd9c8): links, outline-button text, hover on primary buttons.
- **Brand Tint** (#e2f2ef; night #10302c): the "next stop" row highlight, the commuter tile icon background, text selection.

### Secondary
- **Route Line 2 Violet** (#6a4fb3; night #a78bfa): only for route line 2 (its map line and its round "2" badge). Never for actions.
- **You-Are-Here Blue** (#1a73e8): only the commuter's own position dot and its pulse ring, the convention people know from map apps.

### Neutral
- **Page** (#f3f5f4; night #0b1211), **Surface** (#ffffff; night #141d1c), **Sunken** (#eef2f1; night #1c2726): page behind cards, cards and panels, then grey buttons, segmented tracks and cards inside the panel.
- **Ink** (#101a19; night #e8f1ef) for text, **Muted** (#4b5a58; night #a3b5b2) for secondary text, **Line** (#dde3e1; night #2a3836) for dividers and input borders. Card and header edges use a faint 8% ink line instead (7% white at night).

### State
- **Ok** green (#1b7a3a, bg #e2f3e7, text #13602c): online, success messages, "Almost here!" alert, waiting timer, the near distance.
- **Warn** amber (#9a5b00, bg #fff1d6, text #6b3e00): old positions, offline, saved-on-phone.
- **Bad** red (#b3261e, bg #fde8e6, text #8c1d18): errors, full jeepney, danger buttons.

### Named Rules
**The Same Colour, Same Meaning Rule.** Teal means PASIJODA or "press this"; green means ok, amber warning, red danger. A colour never changes meaning between screens, and colour is never the only signal (a word or icon always goes with it).

**The Every Colour Has a Night Twin Rule.** Colours live as CSS variables in `:root` and are redefined under `html.night`. Components read the variables; they do not hard-code day colours.

## Typography
**Font:** Figtree (self-hosted, variable weight 300 to 900, `public/fonts`, swap), falling back to system-ui. Numbers are tabular everywhere so distances and counts do not jiggle as they update.

### Hierarchy
- **Signal** (900, 3.4rem, line-height 1.05): the driver banner word (STOP 3.4rem; PASSENGER AHEAD 1.9rem; CONTINUE 1.6rem). The driver on-board count is 800 (3.4rem, -0.03em). These two stay heavy: drivers read them at arm's length.
- **Display** (600, 2.5rem, line-height 1, -0.03em): the commuter's one big distance. Turns green when near, grey when the position is old.
- **Headline** (600, 1.75rem; h2 1.4rem; start screen h1 2rem; -0.015em, balanced wrapping): page headings.
- **Title** (600, 1.1rem): card headings, tile names (1.2rem). Plate number 500 (1.05rem).
- **Body** (400, 1rem, line-height 1.45): all running text.
- **Label** (600, 1rem): form labels, segmented options (0.95rem), badges (0.8rem), bold text inside sentences. Buttons are 500. Quiet helper text (menu items, notes, steps) is 500.

The type is deliberately light (changed Dec 19 2026 because 700-900 everywhere read as too thick); the logo stays 700.
- **Small** (0.9rem, muted): status lines, error range and age under the distance, helper text. Smallest in use: 0.78rem for chart labels and the hold hint.

## Layout
- Header is 56px (48px in short landscape), sticky, white with a hairline bottom edge.
- Commuter: map fixed full-bleed under the header. Phone: bottom panel up to 62% of the screen height, with a grab handle; the locate button floats just above the panel's top right. 720px and wider: the panel floats 16px from the left and top, 400px wide, over a full-height map.
- Other pages: content column max 1180px with 16px padding (20px from 768px); app screens 720px; login and forms 440px.
- Driver in short landscape (max-height 600px): two columns, banner and counter left, the rest right.
- Admin: sidebar 250px from 1024px; below that it opens from the menu button. Tables turn into stacked label/value rows below 900px.
- Spacing steps in use: 4, 8, 12, 16, with 10px and 14px inside components. Touch targets: 52px for main controls, never under 44px.

## Elevation & Depth
Flat by default. Cards and tiles separate from the page by surface colour and a faint edge, not by shadow.

**Shadow Vocabulary:**
- **Float** (`0 1px 3px rgba(16,26,25,.10), 0 8px 24px -6px rgba(16,26,25,.22)`): things over the map (desktop panel, locate button, "Almost here!" alert), the menu panel, the mobile admin drawer.
- **Raise** (`0 1px 2px rgba(16,26,25,.06), 0 2px 8px -2px rgba(16,26,25,.10)`): chips on the map, the selected segmented option, map zoom buttons.
- **Sheet** (`0 -6px 24px -8px rgba(16,26,25,.28)`): the phone bottom panel's upward shadow.
- At night shadows turn to plain black at higher opacity.

**The Only Floating Things Cast Shadows Rule.** If an element is not floating over the map or over other content, it has no shadow.

## Shapes
- Panels, cards, tiles and banners: 20px. Buttons, segmented tracks, choice rows, cards inside the panel: 14px. Inputs, small buttons, menu rows, selected segments: 10px. Chips, badges, progress bars: full pill.
- Round: line badges, map pins (the jeepney pin is a 12px rounded square), the locate button, the driver +/- buttons (80px circles).
- Borders are 1.5px on inputs and outline buttons, 3px on the PASSENGER AHEAD banner and map pins.
- Icons are inline SVG line icons (2.6px stroke in banners); no images.

## Components

### Buttons
One shape, flat, 52px tall, 14px corners, bold label, optional 24px icon on the left.
- **Primary:** teal fill, white text (dark text at night); hover goes to Brand Teal Deep (devices with hover only). Big variant: full width, 58px, 1.1rem.
- **Grey:** Sunken fill, ink text; hover to Line grey. Used for secondary actions and the driver quick-count buttons.
- **Outline:** surface fill, teal 1.5px border, teal-deep text.
- **Danger:** surface fill, red border, red text. Used for Cancel waiting, End stop, Delete, Reject.
- **States:** press scales to 0.98; focus shows a 3px teal outline 2px out; disabled and busy drop to 60% opacity, busy adds a spinner.
- **Hold to confirm:** Cancel waiting, End stop and End run need a 0.8s hold. A light fill sweeps left to right inside the button and a small "Hold to ..." hint sits under the label; a short tap shakes the hint.
- **Progress inside the button:** "I am waiting here" shows its steps in the button, then ends green with a tick ("Drivers can see you") or amber when saved offline.

### Segmented control
Sunken 4px track, 14px corners; options 46px tall, muted bold text. The selected option is a white chip with the Raise shadow that slides to the choice (260ms). Used for direction (Auto / To Bayan / To Paliparan), Log in / Create account, Commuter / Driver.

### Inputs
52px, 1.5px Line border, 10px corners, surface fill. Focus: teal border plus a 3px soft teal ring. Error: red border, red ring on focus, red message below, one shake.

### Badges and chips
26px pills, 0.8rem bold. Ok and warn badges carry a small dot so colour is not the only signal. On the map they sit on white with the Raise shadow.

### Cards and tiles
White, 20px corners, 16px padding, faint edge, no shadow. Inside the commuter panel, cards switch to Sunken fill with no edge and 14px corners. Start-screen tiles: 56px icon square, name, one-line description, chevron.

### Start screen
Phones: title and tagline, then a fixed mini map (real streets, both route lines, live jeepney pins; no dragging or zooming, so a swipe scrolls the page) in a card that takes the spare height, with "N jeepneys on the route now" under it; Commuter and Driver sit at the bottom in thumb reach. Gaps are 16px (12px on short phones). 1024px and wider: choices on the left, a large live map on the right.

### Commuter panel (signature)
Grab handle, then the next-jeepney row: round line badge (40px), plate, the big distance right-aligned; under it the error range and age in small muted text; then "Then [plate] [distance]" above a divider. Below: direction switch, the full-width primary button, and "Jeepneys on the route" folded.

### Driver banner (signature)
Three strengths so the answer reads at a glance: CONTINUE compact on Sunken grey; PASSENGER AHEAD white with a 3px teal border; STOP the only filled block (teal, 220px tall, centred octagon icon, distance bar). Warnings use amber, errors solid red.

### Map
OpenStreetMap tiles desaturated (55% saturation) by day and inverted to dark at night. Route line 1: solid teal, 6px. Route line 2: dashed violet, 4px, drawn on top. Both sit on a light outline (white by day, page colour at night) so they stay apart on shared roads. Jeepney pin: teal rounded square with a white bus icon and a distance tooltip (ink pill, teal when near). Old positions fade to 45% and turn grey.

### Motion
Short, ease-out (`cubic-bezier(.16,1,.3,1)`), state changes only: 140ms for hovers and presses, 220-320ms for things appearing, 500-600ms for bars filling. Numbers slide in from below when they go up and from above when they go down. Live dots pulse slowly. With reduced motion nothing moves: state changes become short fades and the hold fill still shows.

Every tappable control answers a press: buttons and round or small controls scale down slightly (.92 for round icon buttons, .96-.98 for the rest); full-width rows (menu items, side links) tint instead; fold-out headings dim. Anything that opens moves from where it came from: the account menu grows from its button (160ms), fold-out content eases down 6px (220ms), the admin phone menu slides in from the left (240ms). The commuter panel follows the finger when its handle (44px tall touch area) is dragged and settles folded or open on the iOS sheet curve (`cubic-bezier(.32,.72,0,1)`, 500ms), or springs back in 220ms when the drag did not change its state; a flick over 0.11 px/ms decides the direction. It can be grabbed mid-movement and turns around from where it is; the locate button rides on it. Folded, it ends just under the main button.

Interruptions: the hold fill eases back when released early and a new press continues from where it is; numbers that change several times quickly update in place and slide only after a pause; menus close on Escape (focus back to the button) and on a tap elsewhere, which still goes through. Cards that appear in the panel fade up 8px (220ms); survey statements slide in from the side they come from (200ms); "I was picked up" shows the same Sending... and tick as the waiting button.

## Do's and Don'ts

### Do:
- **Do** keep one big number per screen and let everything else be smaller and quieter.
- **Do** use Brand Teal (#007a6d, night #2bc4b0) for anything pressable and for nothing that is only decoration.
- **Do** read colours from the CSS variables so night mode works; add the night value for any new colour.
- **Do** show how old and how exact a position is next to it (error range, "updated N s ago", amber "Old position").
- **Do** keep touch targets at 52px for main actions and at least 44px for everything else.
- **Do** use the hold-to-confirm button for actions that are hard to undo.
- **Do** give every press a visible result inside the control that was pressed.

### Don't:
- **Don't** use gradients, coloured glow shadows or shadows on things that are not floating.
- **Don't** use green, amber or red for decoration or branding; they mean ok, warning and danger.
- **Don't** use violet for anything except route line 2.
- **Don't** stack the commuter screen into cards; the map is the screen and the panel is the only layer on it.
- **Don't** add a second font, images, or CSS/JS frameworks; the app must stay fast on low-end phones.
- **Don't** add hover-only effects, tilt, confetti or other decorative motion. Hover styles apply only to a mouse (`(hover:hover) and (pointer:fine)`); touch gets press feedback instead.
- **Don't** put Angkas or Grab branding, colours or marks anywhere.
- **Don't** make admin dark; night mode is for the street screens only.
