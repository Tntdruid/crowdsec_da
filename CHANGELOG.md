# Changelog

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
