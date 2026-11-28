#!/bin/sh
# Run by DirectAdmin's Plugin Manager when the plugin is removed.
rm -f /etc/sudoers.d/crowdsec-da /usr/local/sbin/crowdsec-da-helper
echo "Removed the crowdsec_da helper and sudoers rule. CrowdSec itself is untouched."
