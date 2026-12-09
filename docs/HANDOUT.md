# HANDOUT
Updated: 2026-12-07 | Account: 1 | Last commit: fd30da3 (merge of GitHub initial commit onto baseline)

## Status
Repo, rules and docs set up. Code is untouched baseline. docs/ MAP, SETTINGS, DECISIONS now filled from the code. No task started yet.

## Next task
C1: defaults to 20 m and 5 min; rename settings to the paper's terms. Acceptance: settings page shows the new names and values.
Touches: config/pickup.php, app/Models/Setting.php (KEYS), AdminController settings, resources/views/admin/settings.blade.php, PickupService (indicationsNear, expireIndications), tests.

## Pending small changes (batch, ship with a task)
- guest_retention_days is read from config in purgeOld and is not in Setting::KEYS (C15).
- Seeder password is "password" (C19).
- sus_benchmark and map_center are config-only, not in Setting::KEYS.

## Open questions for Patrick (default in brackets)
1. Rename keys stop_match_m -> distance_threshold_m and expiry_minutes -> activity_window_min? [yes; settings table is empty so no data migration]
2. Is the route imported in the dump (about 1000 points) the real route? [assume placeholder until told]

## Blockers
None for C1. Others wait on classmates (see DECISIONS.md).

## Verified findings in code (confirm PLAN section 3)
- WaitingIndication::active() checks status only, not last_seen_at. Expiry depends on pickup:expire running every minute (C2).
- startStop(): zero demand = no active indication within stop_match_m (30 m) of the stop position, no look-back, no stop type, no pickup check (C3, C8).
- endStop(): marks every active indication within 30 m as picked_up (C13).
- Only one route line; DemandService uses s >= s(jeepney) with no direction (C5).
- Tests: 9 unit tests on equations only (C9).

## Last session
Set up rules, docs templates and GitHub repo (smolpaty/pasijoda, private). Read code and SQL once; filled MAP, SETTINGS, DECISIONS, HANDOUT. No code changed.
