<img src="images/logo.svg" alt="" width="96" height="96">

# crowdsec_da — CrowdSec status page for DirectAdmin

An admin-level DirectAdmin plugin that shows what CrowdSec is doing on the
server, without SSH:

- whether the `crowdsec` and `crowdsec-firewall-bouncer` services run, and
  the CrowdSec version;
- on the server that runs the **Local API (LAPI)**: every registered machine
  (agent) and bouncer, with IP, validation and when it was last seen;
- active local bans (IP/range, scenario, country, which machine raised it,
  time left), with a filter box;
- the latest 50 alerts, with simulated ones (for example `exim-spam` in
  simulation mode) marked.

On a server whose own LAPI is switched off (`api.server.enable: false`, an
agent that reports to another server's LAPI) the page says which LAPI it
reports to and shows that LAPI's bans and alerts. Machines and bouncers are
left out there, because an agent's local list is stale.

The page is read-only: it cannot ban or unban.

## How it works

DirectAdmin runs plugin pages as an unprivileged user, and `cscli` needs
root. `scripts/install.sh` therefore:

1. copies `scripts/crowdsec-da-helper` to `/usr/local/sbin/crowdsec-da-helper`
   (owned by root; the plugin directory itself belongs to `diradmin`);
2. writes `/etc/sudoers.d/crowdsec-da`, which lets `diradmin` and the admins
   in `/usr/local/directadmin/data/admin/admin.list` run that helper, and
   nothing else, without a password.

The helper takes exactly one fixed word (`services`, `info`, `machines`,
`bouncers`, `decisions`, `alerts`) and runs the matching read-only
`cscli ... -o json` or `systemctl is-active` command. From
`local_api_credentials.yaml` it prints only the `url` line, never the
password.

## Requirements

- DirectAdmin with its PHP CLI at `/usr/local/bin/php` (`proc_open` or
  `exec` allowed).
- CrowdSec with `cscli` on the same server, `sudo` and `visudo`.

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
`/etc/sudoers.d/crowdsec-da`. Uninstalling removes the helper and the
sudoers file; CrowdSec itself is left alone.

## Tests

```sh
php tests/run.php     # renders the page against canned cscli output
sh tests/helper.sh    # helper argument checks and LAPI/agent detection
```

## Files

```
plugin.conf                    DirectAdmin plugin metadata and update URLs
admin/index.html               The status page (PHP)
lib.php                        Runs the helper, parses and formats its output
lang.php                       English and Danish strings (Latin-1 only)
hooks/admin_txt.html           Admin menu link
images/                        Logo and menu icon
scripts/crowdsec-da-helper     Root helper, installed to /usr/local/sbin
scripts/install.sh             Installs the helper and sudoers rule
scripts/update.sh              Plugin Manager post-update hook (runs install.sh)
scripts/uninstall.sh           Removes the helper and sudoers rule
tests/                         Tests and cscli sample output
```

## Release

Push a tag that matches `version` in `plugin.conf` (for example `v1.0`); the
GitHub Action builds `crowdsec_da.tar.gz` and `version.txt` for the Plugin
Manager.
