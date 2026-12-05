#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -ne 1 ]; then
  exit 1
fi

sha="${1:-}"

if [ "${#sha}" -ne 40 ]; then
  exit 1
fi

if ! printf '%s' "$sha" | grep -Eq '^[0-9a-f]{40}$'; then
  exit 1
fi

exit 0
