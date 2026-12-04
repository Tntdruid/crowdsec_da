#!/bin/sh
# Run by DirectAdmin's Plugin Manager when the plugin is removed.
rm -f /etc/sudoers.d/crowdsec-da /usr/local/sbin/crowdsec-da-helper
rm -rf /etc/crowdsec-da
echo "Removed the crowdsec_da helper, sudoers rule and form secret."
echo "CrowdSec itself, including the 'directadmin' allowlist, is untouched."
