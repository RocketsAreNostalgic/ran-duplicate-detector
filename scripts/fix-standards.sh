#!/usr/bin/env bash
set -euo pipefail

repo_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$repo_root"
if [[ ! -f vendor/bin/phpcbf || ! -r vendor/bin/phpcbf ]]; then
    echo 'PHPCBF launcher is missing or unreadable. Run composer install.' >&2
    exit 2
fi
status=0
php vendor/bin/phpcbf --standard=.phpcs.xml --report=summary "$@" || status=$?
# PHPCBF returns 1 when every fixable violation was repaired successfully.
case "$status" in
    0|1) exit 0 ;;
    *) exit "$status" ;;
esac
