#!/bin/sh
# Single-container demo release: check, migrate, cache, start.
set -eu

fail() {
    echo "demo release failed: $1" >&2
    exit 1
}

echo "demo release: checking configuration (demo profile)"
php artisan prelaunch:check --profile=demo || fail "prelaunch:check"

echo "demo release: migrating with the direct migration connection"
php artisan migrate --force --database=migrate || fail "migrate"

echo "demo release: caching configuration, routes and views"
php artisan config:cache || fail "config:cache"
php artisan route:cache || fail "route:cache"
php artisan view:cache || fail "view:cache"

echo "demo release: starting php-fpm and caddy on port ${PORT:-8080}"
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/demo.conf
