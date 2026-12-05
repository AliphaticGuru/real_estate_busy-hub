#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
VALIDATOR="${SCRIPT_DIR}/../../scripts/validate-sha.sh"

failed=0

accept() {
  local label="$1"
  local value="$2"
  if bash "$VALIDATOR" "$value"; then
    echo "PASS: $label"
  else
    echo "FAIL: $label"
    failed=1
  fi
}

reject() {
  local label="$1"
  local value="$2"
  if ! bash "$VALIDATOR" "$value"; then
    echo "PASS: $label"
  else
    echo "FAIL: $label"
    failed=1
  fi
}

accept "valid sha 0123456789abcdef0123456789abcdef01234567" "0123456789abcdef0123456789abcdef01234567"
accept "valid sha deadbeef repeated five times" "deadbeefdeadbeefdeadbeefdeadbeefdeadbeef"

reject "empty sha" ""
reject "39 character sha" "0123456789abcdef0123456789abcdef0123456"
reject "41 character sha" "0123456789abcdef0123456789abcdef012345678"
reject "uppercase hex sha" "DEADBEEFDEADBEEFDEADBEEFDEADBEEFDEADBEEF"
reject "40 character sha containing g" "0123456789abcdef0123456789abcdef0123456g"
reject "sha with trailing newline" $'deadbeefdeadbeefdeadbeefdeadbeefdeadbeef\n'
reject "command substitution sha" '$(id)'
reject "shell injection sha" 'abc; rm -rf /'
reject "sha with spaces" 'deadbeef deadbeefdeadbeefdeadbeefdeadbeef0000'
reject "--help" '--help'

if [ "$failed" -ne 0 ]; then
  exit 1
fi

exit 0
