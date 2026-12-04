<img src="images/logo.svg" alt="" width="96" height="96">

# crowdsec_da — CrowdSec status page for DirectAdmin

An admin-level DirectAdmin plugin for CrowdSec, in the same panel-like look
as the radicale_dav plugin (colors, font and dark mode follow the panel).
Four tabs:

- **Overview**: whether `crowdsec` and `crowdsec-firewall-bouncer` run, the
  CrowdSec version, and on the server that runs the **Local API (LAPI)**
  every registered machine (agent) and bouncer, with IP, validation and when
  it was last seen.
- **Bans & alerts**: active local bans (IP/range, scenario, country, which
  machine raised it, time left) and the latest 50 alerts, with filter boxes.
  Simulated ones (for example `exim-spam` in simulation mode) are marked.
- **Allowlist** (LAPI server only): add an IP or range permanently or for
  24 hours, 7 or 30 days, with a comment, and remove entries. It uses
  CrowdSec's central allowlists (`cscli allowlists`, CrowdSec 1.6.8+), so an
  entry protects the address on every server that reports to this LAPI.
  Adding an address also lifts its active bans. New entries go into an
  allowlist called `directadmin`, created on first use.
- **Rules**: installed collections, scenarios, parsers, postoverflows and
  AppSec items in groups that fold open and shut, with version and
  description; scenarios in simulation mode, locally changed (tainted) and
  local items, disabled items and available updates are marked, and "Only
  marked" shows just those. The tab also shows whether CrowdSec's nightly
  `crowdsec-hubupdate.timer` is active, when it last ran and when it runs
  next.

On a server whose own LAPI is switched off (`api.server.enable: false`, an
agent that reports to another server's LAPI) the page says which LAPI it
reports to and shows that LAPI's bans and alerts plus its own rules.
Machines, bouncers and allowlists are managed on the LAPI server.

The page cannot ban or unban; the allowlist is the only thing it changes.

## How it works

DirectAdmin runs plugin pages as an unprivileged user, and `cscli` needs
root. `scripts/install.sh` therefore:

1. copies `scripts/crowdsec-da-helper` to `/usr/local/sbin/crowdsec-da-helper`
   (owned by root; the plugin directory itself belongs to `diradmin`);
2. writes `/etc/sudoers.d/crowdsec-da`, which lets `diradmin` and the admins
   in `/usr/local/directadmin/data/admin/admin.list` run that helper, and
   nothing else, without a password.

The helper only knows fixed subcommands. The read-only ones (`services`,
`info`, `machines`, `bouncers`, `decisions`, `alerts`, `hub`, `simulation`,
`hubtimer`, `allowlists`, `allowlist <name>`) run the matching
`cscli ... -o json`, `systemctl is-active`/`systemctl show` or read
`simulation.yaml`; from
`local_api_credentials.yaml` it prints only the `url` line, never the
password. `allow-add <ip|cidr> <hours> <comment>` and
`allow-remove <list> <ip|cidr>` change allowlists; the helper validates every
argument again before calling cscli. `secret` creates and prints the key in
`/etc/crowdsec-da/secret` (root only) that signs the CSRF token of the
allowlist forms.

## Requirements

- DirectAdmin with its PHP CLI at `/usr/local/bin/php` (`proc_open` or
  `exec` allowed).
- CrowdSec with `cscli` on the same server, `sudo` and `visudo`. The
  Allowlist tab needs CrowdSec 1.6.8 or newer.

## Install

Through **Plugin Manager**: add the plugin with this URL

```
https://github.com/Tntdruid/crowdsec_da/releases/latest/download/crowdsec_da.tar.gz
```

DirectAdmin runs `scripts/install.sh` itself. To install by hand, as root:

```sh
mkdir -p /usr/local/directadmin/plugins/crowdsec_da
tar -xzf crowdsec_da.tar.gz -C /usr/local/directadmin/plugins/crowdsec_da
chown -R diradmin:diradmin /usr/local/directadmin/plugins/crowdsec_da
sh /usr/local/directadmin/plugins/crowdsec_da/scripts/install.sh
```

Then open **Admin Level > Extra Features > CrowdSec status**.

If the page says it cannot run cscli, run `install.sh` again and check
`/etc/sudoers.d/crowdsec-da`. Uninstalling removes the helper, the
sudoers file and `/etc/crowdsec-da`; CrowdSec itself, including the
`directadmin` allowlist, is left alone.

## Tests

```sh
php tests/run.php     # renders the page against canned cscli output
sh tests/helper.sh    # helper argument checks and LAPI/agent detection
php -S 127.0.0.1:8765 tests/preview.php   # the page with test data, in a browser
```

Preview options: `?lang=da`, `?mode=agent`, `?dark=1`, `#rules`.

## Files

```
plugin.conf                    DirectAdmin plugin metadata and update URLs
admin/index.html               The status page (PHP)
theme.php                      Look of the page (shared with radicale_dav)
lib.php                        Runs the helper, parses and formats its output
lang.php, lang/<code>.php      Language picker; English and Danish (Latin-1 only)
hooks/admin_txt.html           Admin menu link
images/                        Logo and menu icon
scripts/crowdsec-da-helper     Root helper, installed to /usr/local/sbin
scripts/install.sh             Installs the helper and sudoers rule
scripts/update.sh              Plugin Manager post-update hook (runs install.sh)
scripts/uninstall.sh           Removes the helper, sudoers rule and form secret
tests/                         Tests and cscli sample output
```

## Release

Add a `## <version> — <date>` section to `CHANGELOG.md`, set `version` in
`plugin.conf`, and push a matching tag (for example `v1.3`). The GitHub
Action runs the tests, builds `crowdsec_da.tar.gz` and `version.txt` for the
Plugin Manager, and publishes a release whose notes are that changelog
section plus update instructions (`.github/release-notes.sh`).
