#!/bin/sh
# Run as root after the plugin is in /usr/local/directadmin/plugins/crowdsec_da/
# (DirectAdmin's Plugin Manager runs it on install, and update.sh on update):
#
#   sh /usr/local/directadmin/plugins/crowdsec_da/scripts/install.sh
#
# Installs the root helper outside the plugin directory and a sudoers rule
# that lets DirectAdmin's plugin user(s) run exactly that helper.

set -e

PLUGIN_DIR=/usr/local/directadmin/plugins/crowdsec_da
HELPER=/usr/local/sbin/crowdsec-da-helper
SUDOERS=/etc/sudoers.d/crowdsec-da
ADMIN_LIST=/usr/local/directadmin/data/admin/admin.list

if [ "$(id -u)" -ne 0 ]; then
    echo "Run this script as root." >&2
    exit 1
fi
for tool in sudo visudo cscli; do
    if ! command -v "$tool" >/dev/null 2>&1; then
        echo "$tool is not installed." >&2
        exit 1
    fi
done

echo "==> Setting permissions"
chmod 755 "$PLUGIN_DIR/admin/index.html" "$PLUGIN_DIR/scripts/"*.sh
chmod 644 "$PLUGIN_DIR/hooks/"*.html "$PLUGIN_DIR/images/"*.svg "$PLUGIN_DIR/"*.php "$PLUGIN_DIR/lang/"*.php

# The plugin directory belongs to diradmin, so sudo must point at a copy
# only root can change.
echo "==> Installing $HELPER"
install -o root -g root -m 0755 "$PLUGIN_DIR/scripts/crowdsec-da-helper" "$HELPER"

# DirectAdmin runs admin plugin pages as diradmin or as the logged-in admin,
# depending on version and settings, so allow both.
users=diradmin
if [ -r "$ADMIN_LIST" ]; then
    users="$users $(tr -s ' \t\r\n' '\n' < "$ADMIN_LIST")"
fi

echo "==> Writing $SUDOERS"
tmp=$(mktemp)
trap 'rm -f "$tmp"' EXIT
{
    echo "# Managed by the crowdsec_da DirectAdmin plugin (scripts/install.sh)."
    echo "# Lets DirectAdmin run the plugin's CrowdSec queries and allowlist changes as root."
    echo "Defaults!$HELPER !requiretty"
    for user in $(printf '%s\n' $users | sort -u); do
        if id "$user" >/dev/null 2>&1; then
            echo "$user ALL=(root) NOPASSWD: $HELPER"
            echo "    allowed: $user" >&2
        fi
    done
} > "$tmp"
visudo -cqf "$tmp"
install -o root -g root -m 0440 "$tmp" "$SUDOERS"

echo "==> Checking the helper"
if sudo -n -u diradmin sudo -n "$HELPER" services >/dev/null 2>&1; then
    echo "    diradmin can run the helper."
else
    echo "    !! diradmin could not run the helper through sudo; check $SUDOERS." >&2
fi
echo "Done. Open Admin Level > Extra Features > CrowdSec status."
