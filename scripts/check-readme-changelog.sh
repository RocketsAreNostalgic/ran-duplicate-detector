#!/usr/bin/env bash
#
# Fails unless readme.txt has a changelog entry for its own stable tag.
#
# Release Please updates the stable tag but not the changelog, so a release
# pull request can't pass until someone has written the entry on main. Nothing
# here names the plugin: other RAN plugins can copy the file unchanged. They
# also need "always-update" in release-please-config.json, or the release pull
# request may not pick up the entry, and an entry for their current version.
#
# Usage: bash scripts/check-readme-changelog.sh [path/to/readme.txt]

set -euo pipefail

readme="${1:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/readme.txt}"

if [[ ! -r "$readme" ]]; then
	echo "Can't read $readme." >&2
	exit 1
fi

version="$(awk 'tolower($0) ~ /^stable tag:/ { sub(/^[^:]*:[ \t]*/, ""); sub(/[ \t\r]+$/, ""); print; exit }' "$readme")"

if [[ ! "$version" =~ ^[0-9]+(\.[0-9]+)+ ]]; then
	echo "readme.txt needs a version number as its stable tag; found \"$version\"." >&2
	exit 1
fi

# An entry is "= 1.2.3 =" or "= 1.2.3 - date =" under "== Changelog ==",
# followed by at least one line of text before the next heading.
if ! awk -v version="$version" '
	{ sub(/[ \t\r]+$/, "") }
	/^==[^=]/ { changelog = (tolower($0) ~ /^==[ \t]*changelog[ \t]*==$/); entry = 0; next }
	/^=[^=]/ { entry = (changelog && $2 "" == version ""); next }
	entry && NF { found = 1 }
	END { exit !found }
' "$readme"; then
	echo "readme.txt has no changelog entry for $version. Under \"== Changelog ==\", add \"= $version =\" and say what changed for people who use the plugin." >&2
	exit 1
fi

echo "readme.txt has a changelog entry for $version."
