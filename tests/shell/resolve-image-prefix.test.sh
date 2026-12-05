#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
VALIDATOR="${SCRIPT_DIR}/../../scripts/resolve-image-prefix.sh"

failed=0

accept() {
  local label="$1"
  local input="$2"
  local expected="$3"
  local actual
  actual="$(bash "$VALIDATOR" "$input" 2>/dev/null || true)"
  if [ "$actual" = "$expected" ]; then
    echo "PASS: $label"
  else
    echo "FAIL: $label"
    echo "  expected: ${expected}"
    echo "  actual:   ${actual}"
    failed=1
  fi
}

reject() {
  local label="$1"
  local input="$2"
  if bash "$VALIDATOR" "$input" >/dev/null 2>&1; then
    echo "FAIL: $label"
    failed=1
  else
    echo "PASS: $label"
  fi
}

accept "mixed-case repository is lowered" "AliphaticGuru/real_estate_busy-hub" "ghcr.io/aliphaticguru/real_estate_busy-hub"
reject "repository with space" "Alpine Guru/real_estate_busy-hub"
reject "repository with leading slash" "/Alpine/thing"

if [ "$failed" -ne 0 ]; then
  exit 1
fi

exit 0
