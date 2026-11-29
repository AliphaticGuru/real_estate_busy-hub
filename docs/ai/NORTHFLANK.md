# Northflank free-demo readiness (proposal — not applied)

Status: **read-only assessment**. Nothing was created, changed or deleted on Northflank.
Team: `aliphaticsirajs-team`. Project: `default`.
Local CLI image: `northflank-cli:local` (built from `node:22-alpine3.24`, `npm install -g @northflank/cli`, GNU `coreutils` for the CLI's `env -S` shebang, no secrets baked in).

## 1. Local CLI image (how to run it)

Build (the Dockerfile lives outside the repository, in `/tmp/opencode/northflank-cli/`; it is **not** committed):

```sh
docker build -t northflank-cli:local /tmp/opencode/northflank-cli
```

Run with a config directory mounted from **outside** the repository (`$HOME/northflank-config`). The CLI writes `.northflank` there; no repo file is touched:

```sh
mkdir -p "$HOME/northflank-config"
docker run --rm \
  -v "$HOME/northflank-config":/config \
  -e NF_CONFIG_DIR=/config \
  --user $(id -u):$(id -g) \
  northflank-cli:local --help
```

Verbatim `--help` output was produced locally and includes `login`, `context`, `get`, `list`, `create`, `backup`, `domains`, `registry-credentials`, etc.

For a least-privilege token supplied by the owner (never printed or stored by this task):

```sh
docker run --rm \
  -v "$HOME/northflank-config":/config \
  -e NF_CONFIG_DIR=/config \
  -e NF_API_TOKEN \
  --user $(id -u):$(id -g) \
  northflank-cli:local <read-only command>
```

The CLI also accepts `NORTHFLANK_API_TOKEN` or `NORTHFLANK_API_TOKEN_FILE` (a path to a file inside the mounted config directory). Use `NF_API_TOKEN` from the shell environment only; do not put the value in a file in the repo or in `docker inspect`/logs.

## 2. Access confirmation (read-only attempts)

Commands attempted with **no credentials present**:

```sh
docker run --rm -v "$HOME/northflank-config":/config -e NF_CONFIG_DIR=/config \
  --user $(id -u):$(id -g) northflank-cli:local list projects
```

Raw output:

```
Failed: Error occured while trying to run command, error: No CLI context present. Create context with 'northflank login'
```

No `NORTHFLANK_*` / `NF_*` variables were present in the environment. Therefore:

- Access to team `aliphaticsirajs-team` and project `default` is **unverified**.
- What exists in that project (services, addons, jobs, domains) is **unverified** — nothing was enumerated.

Read-only commands for the owner to run with a token (all are GET/list only):

```sh
northflank list teams
northflank list projects --output json
northflank get project --projectId default --output json
northflank list services --projectId <project-internal-id>
northflank list addons --projectId <project-internal-id>
northflank list jobs --projectId <project-internal-id>
northflank list domains --projectId <project-internal-id>
northflank list regions
```

A project's display name (`default`) may not be its internal id; use the id returned by `list projects`.

## 3. Local sizing test (measured, not dashboard/CLI)

Same merged `demo` image (`busy-hub-demo:merged`, non-root Caddy + two PHP-FPM workers), throwaway Postgres 15, `DB_EMULATE_PREPARES=true`, direct `DB_MIGRATE_*`, 300 requests at 20-way concurrency against a published listing page.

| Limits | Time to `/up` 200 | Home | Listing | Memory idle → load | Load result |
|---|---:|---:|---:|---|---|
| `--cpus 0.1 --memory 256m` | 82 s | 3.174 s | 0.489 s | 107.2 MiB → 111.8 MiB (43.7% of 256m) | 300/300 HTTP 200 |
| `--cpus 0.2 --memory 512m` | 32 s | 1.407 s | 0.374 s | 61.6 MiB → 65.4 MiB (12.8% of 512m) | 300/300 HTTP 200 |

Raw `docker stats` samples for 256m: `111.4MiB / 256MiB (43.52%)`, `111.5MiB (43.54%)`, `111.8MiB (43.67%)`, CPU ~9.7% (capped at 0.1 vCPU).
Raw samples for 512m: `64.86MiB / 512MiB (12.67%)`, `64.98MiB (12.69%)`, `65.36MiB (12.76%)`, CPU ~20%.

**Recommendation:** start at **0.2 vCPU / 512 MB**. 0.1 vCPU / 256 MB stayed healthy with ~56% memory headroom, but the 82 s cold start and 3.17 s home page are poor UX; 0.2/512 halves startup and keeps ~87% memory free. These are **local measurements**, not provider limits.

## 4. Proposed Northflank layout (not applied)

### Service

- One service built from the repository `Dockerfile`, target **`demo`**, context repo root, listening on `$PORT` (default 8080). Host ingress terminates TLS; the image runs plain HTTP only.
- Health check: HTTP GET **`/up`** (Laravel health route, returns 200 after release script/migrations/caches and process start).
- Start command: image `ENTRYPOINT /usr/local/bin/release.sh` (prelaunch demo check → `migrate --force --database=migrate` → cache config/routes/views → supervisord). Do not override it.
- Resources: 0.2 vCPU / 512 MB starting point (local measurement above); scale only from observed metrics.

### Postgres addon

- One managed Postgres addon. Smallest sensible disk: **1 GB** — the local dump is ~51 KB gzipped, seven days of encrypted backups plus WAL and modest listing/inquiry growth fit comfortably; start small and grow from measured usage. **Unverified**: exact addon plan sizes and whether 1 GB is available on the free pool.
- Connect with `DB_HOST`/`DB_PORT`/`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD` from the addon's generated credentials. Migrations use `DB_MIGRATE_*` (direct session, `DB_MIGRATE_SSLMODE=require`).
- `DB_EMULATE_PREPARES`: start `false`; set `true` only if the addon exposes a transaction pooler. **Unverified** whether this addon uses pooling.

### Two jobs

1. **`nightly-backup`** (scheduled, e.g. 02:15 UTC): run `/usr/local/bin/backup.sh` with `BACKUP_MODE=direct`, `GPG_RECIPIENT` and the host-database `PG_*` values from secrets. It reuses the existing gzip → GPG → 7-day retention → optional `rclone` S3 upload path. Encrypted dump only; GPG private key stays off the host.
2. **`minute-cron`** (every minute): run `php artisan schedule:run` inside the service image. `routes/console.php` schedules the backup and the short queue worker; with `QUEUE_CONNECTION=sync` no worker job is needed. If the queue is later switched to `database`, add a separate `queue:work --stop-when-empty --max-time=50` job or let the schedule run it.

### Environment / secrets (names only)

`APP_KEY`, `APP_ENV`, `APP_URL`, `PORT`, `LOG_CHANNEL`, `LOG_LEVEL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_EMULATE_PREPARES`, `DB_SSLMODE`, `DB_MIGRATE_HOST`, `DB_MIGRATE_PORT`, `DB_MIGRATE_DATABASE`, `DB_MIGRATE_USERNAME`, `DB_MIGRATE_PASSWORD`, `DB_MIGRATE_SSLMODE`, `TRUSTED_PROXIES`, `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`, `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `GPG_RECIPIENT`, `S3_BUCKET`, `S3_ENDPOINT`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `ADMIN_EMAIL`.

Secrets (never literal values in repo or docs): `APP_KEY`, `DB_PASSWORD`, `DB_MIGRATE_PASSWORD`, `MAIL_PASSWORD`, `GPG_RECIPIENT` (public key id is not secret but keep it in config), `AWS_SECRET_ACCESS_KEY`. `SESSION_SECURE_COOKIE=true` is set on the real host only (never in `.env.example`).

`QUEUE_CONNECTION=sync` is the starting option: it removes the need for a persistent worker on a free pool and keeps the proposal to exactly two jobs. Cost is inline mail delivery during inquiry submission and verification; switch to `database` plus a worker job when volume justifies it.

### Domain, TLS and trusted proxies

1. Add the custom domain in the host dashboard/CLI (**unverified** exact command), point its DNS CNAME/DNS target at the Northflank-provided hostname, and enable managed TLS (**unverified** whether included in the free pool).
2. Set `APP_URL=https://<domain>` and `SESSION_SECURE_COOKIE=true`; redeploy.
3. For the **first deploy only**, set `TRUSTED_PROXIES=*` so the app boots behind an unknown ingress; `prelaunch:check --profile=demo` will warn. Then measure: read the ingress egress ranges (`northflank list egress-ips`) and/or the `X-Forwarded-For` recorded by Laravel, and replace `*` with the exact comma-separated IP/CIDR list. If the value is `*` or empty, the production prelaunch profile fails. Do not leave `*` in place.
4. Verify `GET /up` → 200, then a public page and a signed verification link through the TLS host.

### Image delivery comparison

| Option | What it means | Pros | Cons | Status |
|---|---|---|---|---|
| Build on Northflank from GitHub | Host clones repo, builds `Dockerfile` target `demo`, tags with SHA | No registry credential; source-of-truth is the repo | Rebuilds on the host, possible drift from CI-built `app`/`caddy` images; target selection must be verified in dashboard/CLI | **unverified** (CLI build commands not checked with credentials) |
| Push to GHCR (private image + read-only pull credential) | Existing workflow already builds `demo:${SHA}` and `demo:latest`; host pulls that exact SHA with a read-only robot/token | Same SHA as production images, reproducible, no rebuild drift, least-privilege pull credential, faster deploys | One credential to manage/rotate | **unverified** (pull credential and private-registry support in the free pool not confirmed) |

**Recommendation:** GHCR with a read-only pull credential. The workflow already produces the SHA-tagged demo image in the same build as production; pulling it avoids a second build and keeps provenance clear. Verify the credential scope with the owner before any deploy.

## 5. Cost table (proposal, rates supplied by owner)

Rates: $0.01667/vCPU-hour, $0.00833/GB-hour memory, $0.11657/GB-month disk, $0.06/GB egress. Month = 730 h. Pool = **$20/month**.

| Scenario | vCPU/mo | Memory/mo | Disk/mo | Egress/mo | Total/mo | Pool headroom | Status |
|---|---:|---:|---:|---:|---:|---:|---|
| Service 0.1 / 256 MB, 1 GB disk, 1 GB egress | $1.22 | $1.52 | $0.12 | $0.06 | **$2.92** | $17.08 | **unverified** (local sizing verified; prices as supplied) |
| Recommended service 0.2 / 512 MB, 1 GB disk, 2 GB egress | $2.43 | $3.04 | $0.12 | $0.12 | **$5.72** | $14.28 | **unverified** |
| Same service + Postgres addon 0.1 / 256 MB, 5 GB disk, 3 GB egress | $3.65 | $4.56 | $0.58 | $0.18 | **$8.97** | $11.03 | **unverified** (addon plan availability unverified) |
| 0.5 vCPU / 1 GB service + 0.2 / 512 MB addon, 10 GB disk, 10 GB egress | $7.30 | $9.12 | $1.17 | $0.60 | **$18.18** | $1.82 | **unverified** |

All provider-side limits (free pool availability, addon plan sizes, managed TLS inclusion, egress allowance, backup destination availability, region) are **unverified** because no dashboard/CLI authentication was available. Local sizing numbers above are measured locally, not verified in dashboard/CLI.

## 6. READ-ONLY pledge

No Northflank resource was created, changed or deleted. No credentials were printed, stored or baked into an image. The CLI image contains only the CLI and its runtime; the only mounted directory is `$HOME/northflank-config`, outside the repository.
