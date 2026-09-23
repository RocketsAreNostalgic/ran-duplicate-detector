#!/usr/bin/env bash
set -euo pipefail

list="$(mktemp)"
trap 'rm -f "$list"' EXIT
find . \( -path './vendor' -o -path './node_modules' -o -path './.git' \) -prune -o -type f -name '*.php' -print0 > "$list"
if [[ ! -s "$list" ]]; then
  echo 'No first-party PHP files found.' >&2
  exit 1
fi
failed=0
while IFS= read -r -d '' file; do
  php -l "$file" || failed=1
done < "$list"
exit "$failed"
