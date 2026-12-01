#!/bin/sh
# Single-container demo release: log each step, check, wait for DB, migrate, cache, start.
set -eu

log() {
    printf '%s %s\n' "$(date -u +%Y-%m-%dT%H:%M:%SZ)" "$*"
}

fail() {
    log "demo release failed: $1" >&2
    exit 1
}

log "release: start"
php -v | head -1
php artisan --version
echo "APP_ENV=${APP_ENV:-unset}"
if [ -n "${DEMO_MODE:-}" ]; then
    echo "DEMO_MODE=set"
else
    echo "DEMO_MODE=unset"
fi
php artisan app:build-info || fail "build info"

log "config check: start"
php artisan prelaunch:check --profile=demo || fail "config check"
log "config check: done"

log "database connectivity: start"
php artisan app:wait-for-db \
    --attempts="${DB_WAIT_ATTEMPTS:-30}" \
    --sleep="${DB_WAIT_SLEEP:-2}" || fail "database connectivity"
log "database connectivity: done"

log "migrate: start"
php artisan migrate --force --database=migrate || fail "migrate"
log "migrate: done"

log "cache: start"
php artisan config:cache || fail "config:cache"
php artisan route:cache || fail "route:cache"
php artisan view:cache || fail "view:cache"
log "cache: done"

log "process start: start (port ${PORT:-8080})"
log "process start: done (handing off to supervisord)"
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/demo.conf
