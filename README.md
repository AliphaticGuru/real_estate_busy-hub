# Verifyhaus Afrika

Verifyhaus Afrika is a verified real estate and construction hub for Nigeria, starting in Abuja. Phase 1 covers the verified property marketplace, company and professional profiles, consultation and inspection requests, the fees, verification-process and blog pages, the per-listing verification workflow, and role-specific dashboards. Phase 1 is implemented and covered by the test suite; payments, chat, rentals and a mobile app are not included.

## Stack

- PHP 8.5 and Laravel 13
- Livewire 4 with Volt, and Alpine.js
- Tailwind CSS 4, built with Vite and Node 22
- PostgreSQL 15
- Docker Compose and Caddy 2
- PHPUnit 12 and Laravel Pint
- GitHub Actions for CI and deployment

## Local setup (WSL)

Prerequisites: Docker Desktop with WSL 2 integration, Git, and ports 80, 443 and 8000 free. Keep the checkout inside the WSL filesystem, not under `/mnt/c`.

Clone the repository and create the environment file:

```bash
git clone <repository-url> busy-hub
cd busy-hub
cp .env.example .env
```

The Compose file supplies the PostgreSQL connection settings to the app container, so the `.env` database values are not used locally.

Start the containers, then install PHP dependencies. The app image does not bundle Composer, so dependencies are installed through the official Composer container. The app is stopped first so it does not read `vendor/` while Composer rewrites it:

```bash
docker compose up -d --build
docker compose stop app
docker run --rm -v "$PWD:/app" -w /app composer:2 install --no-interaction --no-progress
docker compose up -d
```

Generate the application key(first run only):

```bash
docker compose exec -T app php artisan key:generate
```

Create the isolated test database once. The command is safe to rerun:

```bash
docker compose exec -T db psql -U busyhub -d postgres \
  -tc "SELECT 1 FROM pg_database WHERE datname = 'busy_hub_testing'" \
  | grep -q 1 \
  || docker compose exec -T db psql -U busyhub -d postgres \
       -c "CREATE DATABASE busy_hub_testing OWNER busyhub"
```

Run migrations and seed the demo data. Run the seed once on a fresh database: the demo listings use fixed slugs, so a second seed fails the unique slug constraint.

```bash
docker compose exec -T app php artisan migrate
docker compose exec -T app php artisan db:seed
```

Build the front-end assets with Node 22:

```bash
docker run --rm -v "$PWD:/app" -w /app node:22-alpine sh -lc "npm ci && npm run build"
```

Open <https://localhost> through Caddy and accept the locally generated certificate, or open <http://localhost:8000> to reach the app container directly.

## Demo accounts

`php artisan db:seed` runs `RoleSeeder`, `UserSeeder` and `DemoSeeder`, which creates one account per role plus a demo company and demo listings. Every seeded account uses the password `password`.

| Role | Email |
|---|---|
| super_admin | admin@busyhub.test |
| company | company@busyhub.test |
| professional | professional@busyhub.test |
| verifier | verifier@busyhub.test |
| customer | customer@busyhub.test |

## Development

Run the test suite through the app container so it uses the isolated `busy_hub_testing` database:

```bash
docker compose exec -T app php artisan test
```

Check or apply code style with Pint:

```bash
docker compose exec -T app ./vendor/bin/pint --test
docker compose exec -T app ./vendor/bin/pint
```

Rebuild assets after CSS or JavaScript changes:

```bash
docker run --rm -v "$PWD:/app" -w /app node:22-alpine npm run build
```

Run `npm ci` in the same Node container after `package-lock.json` changes.

### Troubleshooting

If `npm ci` fails with `ECONNRESET`, run the same command with host networking:

```bash
docker run --rm --network host -v "$PWD:/app" -w /app node:22-alpine sh -lc "npm ci && npm run build"
```

Always run tests with `docker compose exec -T app php artisan test`. Running `php artisan test` on the host bypasses the container database settings, falls back to SQLite, and does not use the isolated test database.

## Project structure

- `app/Http/Controllers` — public, verification and dashboard controllers.
- `app/Dashboard/DashboardData.php` — role-aware dashboard queries and recent rows.
- `app/Models`, `app/Enums`, `app/Policies` — data model, backed enums and authorization.
- `resources/views` — Blade pages, layouts, components and Livewire views.
- `routes/web.php` and `routes/auth.php` — public, authenticated, verification and auth routes.
- `database/migrations`, `database/factories`, `database/seeders` — schema, test data and demo data.
- `tests` — feature and policy coverage.
- `docs/ai` — project scope, progress and decisions.

Start with `AGENTS.md`, then `docs/ai/PROJECT.md` for scope and architecture rules, `docs/ai/PROGRESS.md` for current status, and `docs/ai/DECISIONS.md` for architectural decisions and their reasons.

## Environment variables

Copy `.env.example` and fill in values locally. Never commit `.env`.

- `WHATSAPP_NUMBER` — fallback WhatsApp number for listing contact links. A company's own WhatsApp number takes precedence.
- `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET` — S3-compatible storage credentials and bucket.
- `AWS_USE_PATH_STYLE_ENDPOINT` — set to `true` for path-style S3 endpoints.
- `config/filesystems.php` also reads `AWS_ENDPOINT` and `AWS_URL`; add them to `.env` when pointing the S3 disk at Cloudflare R2 or another non-AWS provider.
- `TRUSTED_PROXIES` — comma-separated IPs/CIDRs allowed to set `X-Forwarded-*` headers. In production this is the pinned address of the Caddy container (`172.28.0.10` in `docker-compose.prod.yml`), so a client that sends its own `X-Forwarded-For` cannot change the IP Laravel records or throttles by. In the single-container demo it is `127.0.0.1` (the Caddy-to-php-fpm loopback hop), paired with `servers { trusted_proxies static private_ranges }` in `Caddyfile.demo`, which keeps the host ingress's forwarded headers; this assumes the ingress connects from a private address and the container is reachable only through it. If a CDN or load balancer is added in front of Caddy, add its ranges here **and** to Caddy's `trusted_proxies`, or client IPs will be wrong.

Secrets belong in environment variables or the deployment platform, never in the repository.

### Email and queues

Inquiry notifications are sent through Laravel's mail and queue system. Mail settings come from environment variables only:

- `MAIL_MAILER` — transport. `.env.example` uses `log`, which writes the rendered email to `storage/logs/laravel.log` for local development.
- `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` — SMTP connection details when `MAIL_MAILER=smtp`.
- `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` — sender identity. `MAIL_FROM_NAME` defaults to `APP_NAME`.

`QUEUE_CONNECTION=database` is the default and needs no external service; the `jobs` and `failed_jobs` tables already exist in `database/migrations`.

Run a worker locally with:

```sh
php artisan queue:work --tries=3 --max-time=3600
```

`docker-compose.yml` and `docker-compose.prod.yml` both define a `queue` service that runs that command with `restart: unless-stopped`, so notifications are delivered without a manual worker.

For a free-tier SMTP provider, [Brevo](https://www.brevo.com/) offers a free plan with a daily sending limit. Set `MAIL_MAILER=smtp`, `MAIL_HOST=smtp-relay.brevo.com`, `MAIL_PORT=587`, and put the SMTP login and key in `MAIL_USERNAME` and `MAIL_PASSWORD`. Keep the credentials in the deployment environment, never in the repository.

Resend can be used over SMTP without the PHP SDK: set `MAIL_HOST=smtp.resend.com`, `MAIL_PORT=587`, `MAIL_USERNAME=resend`, and `MAIL_PASSWORD` to your Resend API key (`RESEND_API_KEY` in the production env example). No Composer package is needed.

## Deployment

The intended path is a free-tier demo first, then a single VPS running Docker Compose and Caddy. Later phases may move to AWS, GCP or Kubernetes.

### Free demo hosting

The `demo` Dockerfile target builds **one non-root container** (Caddy on plain HTTP at `$PORT`, default `8080`, plus PHP-FPM under `supervisord`). The host ingress terminates TLS; nothing in this repository is provider-specific and no deploy step is added for demos. The same SHA-tagged image is built alongside `app` and `caddy` in `.github/workflows/deploy.yml`.

Start it with an env file only — no `.env` is baked into the image. Required variable names (see `.env.demo.example` for placeholders):

`APP_KEY`, `APP_URL`, `APP_FORCE_HTTPS`, `APP_DEBUG`, `APP_ENV`, `APP_NAME`, `PORT`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_EMULATE_PREPARES`, `DB_SSLMODE`, `DB_MIGRATE_HOST`, `DB_MIGRATE_PORT`, `DB_MIGRATE_DATABASE`, `DB_MIGRATE_USERNAME`, `DB_MIGRATE_PASSWORD`, `DB_MIGRATE_SSLMODE`, `TRUSTED_PROXIES`, `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_SECURE_COOKIE`, `CACHE_STORE`, `QUEUE_CONNECTION`, `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `GPG_RECIPIENT`.

- `TRUSTED_PROXIES` accepts a comma-separated IP/CIDR list. Use `127.0.0.1` for the single-container demo (the Caddy-to-php-fpm hop) with `TRUSTED_PROXIES=127.0.0.1` in `.env.demo.example`; `prelaunch:check --profile=demo` accepts it and warns for `*`. `*` is accepted **for a throwaway demo only**; the check prints a warning for it (and for `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log`, a non-HTTPS `APP_URL`, and an insecure session cookie) but does not fail. The release script runs this check before migrating.
- `APP_FORCE_HTTPS=true` keeps generated asset, link and redirect URLs on `https` when `APP_URL` itself is `https`, even if a request reaches the container over plain HTTP. It is true in `.env.demo.example` and `.env.production.example`, false in `.env.example`.
- Health checks: `GET /ready` returns 200 with an empty body only when a trivial DB query succeeds and 503 with an empty body otherwise; it is the recommended Northflank readiness check. `GET /up` stays the liveness check. `/ready` is not in the sitemap and carries `noindex, nofollow` for the demo.
- `DB_EMULATE_PREPARES=true` is for hosts with a transaction pooler; migrations always use the separate direct `DB_MIGRATE_*` connection via `php artisan migrate --force --database=migrate`.
- `SESSION_DRIVER=database` and `CACHE_STORE=database` are recommended because the filesystem is ephemeral. `QUEUE_CONNECTION=database` needs a worker; `QUEUE_CONNECTION=sync` delivers mail inline and needs no worker but adds latency to requests.
- Mail must be SMTP on the real host (`MAIL_MAILER=smtp`); the local rehearsal uses `MAIL_MAILER=log` and reads verification links from container logs.

On first boot the image runs `prelaunch:check --profile=demo`, migrates, caches config/routes/views, then starts the web processes. It never seeds demo data: `APP_ENV=production` makes `db:seed` roles-only, and no `@busyhub.test` account or known-password account is created. Create an admin explicitly with `php artisan app:create-admin --force` after setting `ADMIN_EMAIL` (the `@busyhub.test` domain is rejected); a random password is generated and printed once if `ADMIN_PASSWORD` is unset.

Cron-friendly commands, every minute on the host (`* * * * *`):

```sh
php artisan schedule:run
# only when QUEUE_CONNECTION=database:
php artisan queue:work --stop-when-empty --max-time=50
```

`routes/console.php` schedules the short worker every minute and `backup.sh` daily at 02:15 in `BACKUP_MODE=direct`. The backup runs `pg_dump` against the **host database**, gzips and GPG-encrypts it to a recipient key, keeps seven days locally and optionally uploads via `rclone`/`S3_BUCKET`. The GPG private key stays off the host; never commit it.

In the host dashboard check: **RAM** usage against the 512 MB-class limit (`demo release` needs headroom for Caddy + two PHP-FPM workers), **database size** against the included allowance, **backups** (encrypted files existing and retention working), **custom domain** pointing at the service with host-terminated TLS, and **region** close to Abuja users.

Limits: no uploads yet (file storage is not implemented), the container filesystem is **ephemeral** — only the host database and external backups survive a restart. Body size is capped at 2 MB at the HTTP edge.

### Production deploy workflow (`.github/workflows/deploy.yml`)

- Trigger: **manual only** (`workflow_dispatch`) during the build/dry-run phase.
  - Inputs: `dry_run` (default `true`) — when `true`, the workflow builds and pushes the images to GHCR but never connects to a server; when `false` it deploys.
  - `sha` (optional) — commit SHA to build and deploy; defaults to the commit of the dispatch.
- The workflow builds the `app` and `caddy` images from the same commit, both tagged with the commit SHA plus `:latest`, and pushes both to GHCR.
- On deploy it logs into GHCR, then over SSH as a dedicated non-root deploy user runs `scripts/deploy.sh <sha>` on the server (plain `ssh`, `set -euo pipefail`, never echoes secret values).
- The deploy job runs with `environment: production`, a concurrency group (`deploy-production`) and minimal permissions (`contents: read`, `packages: write`).
- Automatic triggering from `main`/CI (`workflow_run` or `push`) is deliberately not enabled in this phase; enabling it once the first server exists is a Stage 2c decision.

### One-time first-server bootstrap (not executed yet)

1. Create a dedicated non-root deploy user with Docker group membership on the VPS.
2. Install Docker Engine and the Compose plugin on the VPS.
3. `docker login` on `ghcr.io` with a read-only personal access token as that user.
4. Place `docker-compose.prod.yml` and a production `.env` in `/var/www/busy-hub`.
5. Run the first deploy (`workflow_dispatch` with `dry_run: false`), which migrates and starts the stack.
6. Seed only the roles: `php artisan db:seed --class=RoleSeeder --force`.
7. Create the first super admin: `php artisan app:create-admin --force`.

### Deploy SSH key hardening

The deploy key is restricted with a forced command, so it cannot be used for
anything but the deploy entry script:

```text
deploy  ssh-ed25519 AAAAC3NzaC5lZDI1NTE5AAAAI...  deploy-user@203.0.113.10 \
        "command=\"/var/www/busy-hub/scripts/deploy-entry\",no-port-forwarding,no-agent-forwarding,no-pty,no-X11"
```

`/var/www/busy-hub/scripts/deploy-entry`:

```bash
#!/usr/bin/env bash
set -euo pipefail
if [ $# -ne 1 ]; then
  echo "deploy-entry: usage: deploy-entry <sha>" >&2
  exit 2
fi
exec /var/www/busy-hub/scripts/deploy.sh "$1"
```

with `chmod 750` on the entry and `chmod 700` on the deploy state directory. The
workflow writes the private key to a `mktemp` file, `chmod 600`, uses it with
`IdentitiesOnly=yes`, uses a `PROD_SSH_HOST_KEY` known_hosts entry with
`StrictHostKeyChecking=yes`, passes the key and the deploy user through `env:`
only, removes the temp files via an `EXIT` trap and never echoes secret values.

### Manual rollback

A deploy records the previous release in `/var/www/busy-hub/deploy-state/previous-sha` and, if any deploy step fails, restores the previous release for **both** images (`app` and `caddy`) with the same SHA tag.

For a manual rollback to a known SHA:

```sh
IMAGE_TAG=<previous-sha> docker compose -f docker-compose.prod.yml --env-file .env up -d
docker compose -f docker-compose.prod.yml --env-file .env pull
```

Note: the manual rollback command does not go through the main-head CI gate (that gate applies to the deploy workflow's `origin/main` head check); it re-runs the deploy script for an older SHA directly.

### Migration compatibility

Migrations must be **backward compatible** with the previous release: rollback does not revert the database, so a new release must keep old code paths working while the database catches up.

### Production secrets and variables (names only)

- GitHub repository secrets: `PROD_SERVER_IP`, `DEPLOY_SSH_KEY` (dedicated deploy user key), plus the GitHub token usage for GHCR (`GITHUB_TOKEN` is provided by the workflow).
- Deployment environment variables (from the server `.env`): `APP_KEY`, `DB_PASSWORD`, `POSTGRES_*`, `TRUSTED_PROXIES`, `MAIL_*`, `AWS_*`.

Keep production secrets in the deployment environment or GitHub repository secrets, and never commit `.env`.

### Backup and restore rehearsal

- `backup.sh` dumps the production database with `pg_dump` inside the db container, gzips and (when `GPG_RECIPIENT` is set) encrypts with gpg, uploads to the S3-compatible bucket when `S3_BUCKET` is set, and keeps 7 days locally.
- `restore.sh --confirm` downloads/dumps from the backup location, decrypts with the private key when the backup is encrypted, and restores into a **new disposable database** (`busy_hub_restore_<timestamp>`), dropping it afterwards; it never touches the live database without `--confirm`.
- A systemd timer/unit pair is kept in the repository at `deploy/busy-hub-backup.{service,timer}` (not installed on the server).

### Backup and restore rehearsal: GPG key separation (C.1)

Exact procedure proven on this host:

```sh
# 1. Inspect secret keys (empty on this host before the C.1 throwaway test key).
gpg --list-secret-keys

# 2. Generate a throwaway test key (no passphrase).
export GNUPGHOME=/tmp/opencode/gnupg-test
mkdir -p /tmp/opencode/gnupg-test && chmod 700 /tmp/opencode/gnupg-test
gpg --homedir /tmp/opencode/gnupg-test --batch --passphrase '' \
    --quick-generate-key "C Backup Test <ctest@example.com>" default default never

# 3. Export the private key and decrypt using only that copy in a fresh GNUPGHOME.
gpg --homedir /tmp/opencode/gnupg-test --batch --yes --trust-model always \
    --encrypt --recipient ctest@example.com --output /tmp/opencode/gpg-enc.gpg /tmp/opencode/gpg-plain.txt
gpg --homedir /tmp/opencode/gnupg-test --batch --yes --export-secret-keys > /tmp/opencode/gpg-test-secret.asc
chmod 600 /tmp/opencode/gpg-test-secret.asc
rm -rf /tmp/opencode/gnupg-fresh && mkdir -p /tmp/opencode/gnupg-fresh && chmod 700 /tmp/opencode/gnupg-fresh
gpg --homedir /tmp/opencode/gnupg-fresh --batch --yes --import /tmp/opencode/gpg-test-secret.asc
gpg --homedir /tmp/opencode/gnupg-fresh --batch --yes --decrypt /tmp/opencode/gpg-enc.gpg

# 4. Decryption must FAIL in an empty keyring without the key.
rm -rf /tmp/opencode/gnupg-empty && mkdir -p /tmp/opencode/gnupg-empty && chmod 700 /tmp/opencode/gnupg-empty
gpg --homedir /tmp/opencode/gnupg-empty --batch --yes --decrypt /tmp/opencode/gpg-enc.gpg   # -> fails: No secret key

# 5. The private key must be stored offline and removed from the server and from
#    this machine after the test.
```

Expected results: step 3/4 decrypt succeeds using only the exported private key in a fresh `GNUPGHOME`; step 5 fails with `No secret key` in an empty keyring. After the test, the private key material must be removed from the server and from this host.

Rehearsal sequence (local, no S3): start the production stack with a local `.env`, run `backup.sh`, restore into a disposable database, compare row counts, stop/start the stack to prove persistence, delete the disposable database.
