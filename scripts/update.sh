#!/bin/sh
# Run by DirectAdmin's Plugin Manager after it updates this plugin: installs
# the (possibly changed) helper and sudoers rule again.

exec sh "$(dirname "$0")/install.sh"
