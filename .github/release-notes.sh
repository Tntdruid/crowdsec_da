#!/bin/sh
# Prints GitHub release notes for a version: its CHANGELOG.md section, how to
# install or update, and links to the full changelog and the diff against the
# previous release.
#
#   sh .github/release-notes.sh 1.3 > notes.md
set -eu

version=$1
repo=https://github.com/Tntdruid/crowdsec_da

# The "## <version> — <date>" section, up to the next "## " heading.
changes=$(awk -v v="$version" '
    /^## / { if (found) exit; if ($2 == v) { found = 1; next } }
    found { print }
' CHANGELOG.md | sed -e '/./,$!d')

if [ -z "$changes" ]; then
    echo "No CHANGELOG.md section for $version" >&2
    exit 1
fi

# The release before this one, from CHANGELOG.md's order (newest first).
previous=$(awk -v v="$version" '
    /^## [0-9]/ { if (found) { print $2; exit } if ($2 == v) found = 1 }
' CHANGELOG.md)

cat <<NOTES
## What's new

$changes

## Install or update

- **Existing installs:** DirectAdmin → Plugin Manager → **Update**. The button
  turns active once DirectAdmin has checked for updates; to update right away,
  run as root:
  \`\`\`sh
  cd /usr/local/directadmin/plugins/crowdsec_da && curl -sL $repo/releases/latest/download/crowdsec_da.tar.gz | tar -xz && chown -R diradmin:diradmin . && sh scripts/update.sh
  \`\`\`
- **New installs:** Plugin Manager → add
  \`$repo/releases/latest/download/crowdsec_da.tar.gz\`, or follow the
  [install guide]($repo#install).
- CrowdSec itself and its data (bans, allowlists, rules) are not touched.

NOTES

if [ -n "$previous" ]; then
    printf '**Full changelog:** [CHANGELOG.md](%s/blob/v%s/CHANGELOG.md) · **Compare:** [v%s...v%s](%s/compare/v%s...v%s)\n' \
        "$repo" "$version" "$previous" "$version" "$repo" "$previous" "$version"
else
    printf '**Full changelog:** [CHANGELOG.md](%s/blob/v%s/CHANGELOG.md)\n' "$repo" "$version"
fi
