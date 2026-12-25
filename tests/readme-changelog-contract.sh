#!/usr/bin/env bash
#
# Checks that scripts/check-readme-changelog.sh passes and fails when it should.

set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
readme="$(mktemp)"
trap 'rm -f "$readme"' EXIT

# Usage: expect pass|fail "description" "readme text, with \n for new lines"
expect() {
	local actual=pass
	printf '%b' "$3" > "$readme"
	bash "$root/scripts/check-readme-changelog.sh" "$readme" > /dev/null 2>&1 || actual=fail
	if [[ "$actual" != "$1" ]]; then
		echo "Expected $1, got $actual: $2" >&2
		exit 1
	fi
}

expect pass 'an entry for the stable tag' 'Stable tag: 1.2.0\n== Changelog ==\n= 1.2.0 =\n* New.\n= 1.1.0 =\n* Old.\n'
expect pass 'a dated entry with Windows line endings' 'Stable tag: 1.2.0\r\n== Changelog ==\r\n= 1.2.0 - 2026-01-01 =\r\n* New.\r\n'
expect fail 'only an older entry' 'Stable tag: 1.2.0\n== Changelog ==\n= 1.1.0 =\n* Old.\n'
expect fail 'an entry with no text' 'Stable tag: 1.2.0\n== Changelog ==\n= 1.2.0 =\n\n= 1.1.0 =\n* Old.\n'
expect fail 'an entry only in the upgrade notice' 'Stable tag: 1.2.0\n== Changelog ==\n= 1.1.0 =\n* Old.\n== Upgrade Notice ==\n= 1.2.0 =\nNew.\n'
expect fail 'versions that are only equal as numbers' 'Stable tag: 1.1\n== Changelog ==\n= 1.10 =\n* New.\n'
expect fail 'no changelog' 'Stable tag: 1.2.0\n== Description ==\nText.\n'
expect fail 'a stable tag that is not a version' 'Stable tag: trunk\n== Changelog ==\n= trunk =\n* New.\n'

echo 'Readme changelog check passes and fails when it should.'
