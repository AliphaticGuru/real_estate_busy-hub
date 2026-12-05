#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -ne 1 ]; then
  echo "resolve-image-prefix.sh: usage: resolve-image-prefix.sh <github_repository>" >&2
  exit 2
fi

repository="${1:-}"
image_prefix="ghcr.io/${repository,,}"

if ! printf '%s' "$image_prefix" | grep -Eq '^ghcr\.io/[a-z0-9._/-]+$'; then
  echo "resolve-image-prefix.sh: refusing invalid Docker image prefix: ${image_prefix}" >&2
  exit 1
fi

if ! printf '%s' "$image_prefix" | grep -Eq '^ghcr\.io/([a-z0-9]+([._-]?[a-z0-9]+)*)(/[a-z0-9]+([._-]?[a-z0-9]+)*)*$'; then
  echo "resolve-image-prefix.sh: refusing Docker image prefix with empty path segments: ${image_prefix}" >&2
  exit 1
fi

echo "$image_prefix"
