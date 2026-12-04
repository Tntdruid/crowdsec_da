# Changelog

## 1.3 — 2026-12-04

- **Rules tab is easier to scan.** Each group (collections, scenarios,
  parsers, ...) folds open and shut; only collections start open. A group's
  header shows how many of its items are marked.
- **"Only marked"** shows just the rules worth a look: scenarios in
  simulation, locally changed (tainted) and local items, available updates
  and disabled items.
- Rule rows are one line each, with the description in its own column (full
  text on hover), and the columns line up across groups.
- The filter box searches every group and opens the groups with matches.
- **Automatic updates:** the Rules tab shows CrowdSec's nightly
  `crowdsec-hubupdate.timer`: whether it is active, when it last ran and
  whether that run worked, and when it runs next. A server without the timer
  gets a hint.
- Release notes are built from this changelog, with update instructions and
  a link to the changes since the previous release.

## 1.2 — 2026-12-04

- New look, shared with the radicale_dav plugin (`theme.php`): it takes
  colors, font and dark mode from the DirectAdmin panel.
- The page is split into tabs: Overview, Bans & alerts, Allowlist and Rules.
- **Allowlist** (LAPI server only): add an IP or range, permanently or for
  24 hours, 7 or 30 days, with a comment; remove entries again. Uses
  CrowdSec's central allowlists (`cscli allowlists`, CrowdSec 1.6.8 or
  newer), so an entry applies to every server that reports to this LAPI.
  Adding an address also lifts its active bans. Entries go into an
  allowlist called `directadmin`; entries of other lists are shown and can
  be removed, except lists managed from the CrowdSec console. The forms are
  protected by a CSRF token keyed with a secret in `/etc/crowdsec-da/`.
- **Rules**: installed collections, scenarios, parsers, postoverflows and
  AppSec items, with version and description. Scenarios in simulation mode,
  locally changed (tainted) and local items, and available updates are
  marked.
- Translations moved to `lang/<code>.php`.
- `tests/preview.php` shows the page with the test data in a browser.

## 1.1 — 2026-11-28

- IP addresses no longer wrap onto two lines.
- Long auto-generated machine IDs are shortened with "..." in the bans and
  alerts tables; the full name shows on hover.

## 1.0 — 2026-11-28

- First version: read-only admin status page for CrowdSec. Shows service
  state and version, machines and bouncers (on the LAPI server), active
  local bans and the latest 50 alerts, with simulated ones marked.
- Detects agent-only servers (`api.server.enable: false`) and shows which
  LAPI they report to instead of their stale machine/bouncer lists.
- Root access goes through `/usr/local/sbin/crowdsec-da-helper`, which only
  runs fixed read-only queries, via `/etc/sudoers.d/crowdsec-da`.
- English and Danish strings.
