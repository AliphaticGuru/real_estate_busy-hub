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

### Provider-pricing caveats (all **unverified**)

- The behaviour of the **Sandbox** at the **$20 monthly pool** is undocumented in the pricing snapshots we found (what is throttled, slept, or billed after the pool is spent). Treat all Sandbox limits as **unverified** until checked in the dashboard.
- A **card requirement** is disputed between two snapshots of the pricing page (one shows a card required to activate, the other does not). **Unverified** — do not assume either.
- The **Postgres disk minimum is claimed as 4 GiB** in one snapshot, which conflicts with the 1 GB proposal below. **Unverified** until checked in the dashboard; the disk size is therefore a parameter with both options costed in section 5.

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
- Liveness: HTTP GET **`/up`** (Laravel health route, returns 200 after release script/migrations/caches and process start). Keep this as the container liveness probe. Set the healthcheck **start period to at least 120 s**: locally the release script plus process start reached `/up` in **32 s at 0.2 vCPU** and **82 s at 0.1 vCPU**; a 120 s start period avoids a false unhealthy/restart loop during a cold start. The 120 s value is a local-measurement recommendation; the provider's configurable minimum is **unverified**.
- Readiness: HTTP GET **`/ready`** is the recommended Northflank health/readiness check once the database is connected. It returns **200 with an empty body** only when a trivial `SELECT 1` succeeds, otherwise **503 with an empty body** (no error details). It is not in the sitemap and carries `noindex, nofollow` for the demo. Use `/ready` for readiness and keep `/up` for liveness.
- Start command: image `ENTRYPOINT /usr/local/bin/release.sh` (prelaunch demo check → `migrate --force --database=migrate` → cache config/routes/views → supervisord). Do not override it.
- Resources: 0.2 vCPU / 512 MB starting point (local measurement above); scale only from observed metrics.

### Deploys cause about a minute of downtime on the Sandbox: when to deploy

**Unverified** provider behaviour. Local cold starts were 32 s (0.2 vCPU) and 82 s (0.1 vCPU), so a replacement container is expected to be unavailable for roughly a minute while migrations, caches and process start complete. Until the host's rollout behaviour is verified in the dashboard/CLI:

- Deploy outside peak viewing hours and avoid deploying while an inquiry or verification email is being submitted (`QUEUE_CONNECTION=sync` sends inline).
- Announce maintenance if a demo link will be shared during the deploy window.
- Prefer image pulls over host-side rebuilds (see section on image delivery) to keep the window near the measured cold-start time.
- Watch `/up` for liveness and `/ready` for readiness after deploy; do not assume "deploy finished" means "application healthy".

### Postgres addon

- One managed Postgres addon. Treat disk size as a **parameter `D`**:
  - **`D = 1 GB` (proposal)** — the local dump is ~51 KB gzipped, so seven days of encrypted backups, WAL and modest listing/inquiry growth fit comfortably. **Unverified**: this option conflicts with the claimed 4 GiB minimum below.
  - **`D = 4 GiB` (claimed minimum)** — from one pricing-page snapshot; use this if the dashboard confirms the minimum. **Unverified**.
  - Cost is linear at $0.11657/GB-month: `D=1` ≈ **$0.12/mo**, `D=4` ≈ **$0.47/mo** (difference ≈ **$0.35/mo**). Both are costed in section 5.
- Connect with `DB_HOST`/`DB_PORT`/`DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD` from the addon's generated credentials. Migrations use `DB_MIGRATE_*` (direct session, `DB_MIGRATE_SSLMODE=require`).
- `DB_EMULATE_PREPARES`: start `false`; set `true` only if the addon exposes a transaction pooler. **Unverified** whether this addon uses pooling.

### Two jobs

1. **`nightly-backup`** (scheduled, e.g. 02:15 UTC): run `/usr/local/bin/backup.sh` with `BACKUP_MODE=direct`, `GPG_RECIPIENT` and the host-database `PG_*` values from secrets. It reuses the existing gzip → GPG → 7-day retention → optional `rclone` S3 upload path. Encrypted dump only; GPG private key stays off the host.
2. **`minute-cron`** (every minute): run `php artisan schedule:run` inside the service image. `routes/console.php` schedules the backup and the short queue worker; with `QUEUE_CONNECTION=sync` no worker job is needed. If the queue is later switched to `database`, add a separate `queue:work --stop-when-empty --max-time=50` job or let the schedule run it.

### Environment / secrets (names only)

`APP_KEY`, `APP_ENV`, `DEMO_MODE`, `DEMO_MAIL_ENABLED`, `APP_URL`, `APP_FORCE_HTTPS`, `PORT`, `LOG_CHANNEL`, `LOG_LEVEL`, `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_EMULATE_PREPARES`, `DB_SSLMODE`, `DB_MIGRATE_HOST`, `DB_MIGRATE_PORT`, `DB_MIGRATE_DATABASE`, `DB_MIGRATE_USERNAME`, `DB_MIGRATE_PASSWORD`, `DB_MIGRATE_SSLMODE`, `TRUSTED_PROXIES`, `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_SECURE_COOKIE`, `CACHE_STORE`, `QUEUE_CONNECTION`, `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_TIMEOUT`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `GPG_RECIPIENT`, `S3_BUCKET`, `S3_ENDPOINT`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `ADMIN_EMAIL`.

Secrets (never literal values in repo or docs): `APP_KEY`, `DB_PASSWORD`, `DB_MIGRATE_PASSWORD`, `MAIL_PASSWORD`, `GPG_RECIPIENT` (public key id is not secret but keep it in config), `AWS_SECRET_ACCESS_KEY`. `SESSION_SECURE_COOKIE=true` is set on the real host only (never in `.env.example`).

`QUEUE_CONNECTION=sync` is the starting option: it removes the need for a persistent worker on a free pool and keeps the proposal to exactly two jobs. Cost is inline mail delivery during inquiry submission and verification; switch to `database` plus a worker job when volume justifies it.

### Demo safety and sample content (implemented locally, provider impact unverified)

Setting `APP_ENV=demo` **or** `DEMO_MODE=true` enables demo safety: a visible **“Demo environment, sample data”** banner in the public, app and guest layouts, `X-Robots-Tag: noindex, nofollow` on every response, `/robots.txt` with `Disallow: /`, and a forced `log` mail transport unless `DEMO_MAIL_ENABLED=true` with real SMTP values. None of this appears when both flags are unset.

`php artisan demo:seed-content` creates clearly labelled sample companies, listings (one verified, one pending) and professionals. Every visible title/description contains “Sample”; sample users have `.test` emails and random passwords nobody knows. The command refuses to run unless `DEMO_MODE=true`. **Demo logins come only from `php artisan app:create-admin`** — do not share or publish the sample accounts.

### Mail on the demo (verified provider values, unverified pool behaviour)

Resend's published SMTP settings (checked in Resend's SMTP and Laravel SMTP docs) are:

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.resend.com
MAIL_PORT=587            # STARTTLS; 465 is implicit TLS; 25/2587/2465 also documented
MAIL_SCHEME=tls
MAIL_USERNAME=resend     # literal string, not an email address
MAIL_PASSWORD=<Resend API key with Sending access>   # secret, never in repo/docs
MAIL_FROM_ADDRESS=<address on a domain verified in Resend>
MAIL_FROM_NAME="${APP_NAME}"
MAIL_TIMEOUT=10          # short timeout; see below
DEMO_MODE=true           # required for demo:seed-content and demo safety
DEMO_MAIL_ENABLED=true   # only after MAIL_* above are set with real credentials
```

Any other SMTP provider works with its own documented `MAIL_*` values; the app has no provider-specific code. A verified sending domain and a sending-only API key are prerequisites (**unverified** whether a free SMTP quota is available on this host).

`MAIL_TIMEOUT` is being introduced with a **10-second default** (config `mail.mailers.smtp.timeout`) so `QUEUE_CONNECTION=sync` cannot make an inquiry submission or verification request hang on an unreachable SMTP host. With sync mail the request still pays the connection cost; move to `database` + a worker job if that latency is unacceptable. **Unverified**: whether 10 s is the provider's own connection limit.

### Domain, TLS and trusted proxies

1. Add the custom domain in the host dashboard/CLI (**unverified** exact command), point its DNS CNAME/DNS target at the Northflank-provided hostname, and enable managed TLS (**unverified** whether included in the free pool).
2. Set `APP_URL=https://<domain>` and `SESSION_SECURE_COOKIE=true`; redeploy.
3. Set `APP_URL=https://<domain>`, `SESSION_SECURE_COOKIE=true` and `APP_FORCE_HTTPS=true`; redeploy. Forced https keeps generated asset and link URLs https even if a request arrives over the container's plain HTTP port.
4. Set `TRUSTED_PROXIES=127.0.0.1` (the Caddy-to-php-fpm hop inside the demo container). `Caddyfile.demo` uses `servers { trusted_proxies static private_ranges }` so Caddy preserves the host ingress's `X-Forwarded-Proto`/`X-Forwarded-For` instead of replacing them before php-fpm sees them; php_fastcgi passes that original scheme and client address through. This is safe **only** while the container is reachable solely through the host ingress and the ingress connects from a private address — the assumption documented for this demo. `prelaunch:check --profile=demo` accepts `127.0.0.1` and warns for `*`; the production profile still fails on `*` or empty. If the ingress is public or the container becomes directly reachable, replace `private_ranges` with the exact ingress CIDR and add the same range to `TRUSTED_PROXIES`.
5. Verify `GET /ready` → 200 and `GET /up` → 200, then a public page and a signed verification link through the TLS host; confirm the HTML references `https://` assets.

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
| Service 0.1 / 256 MB, 1 GB disk, 1 GB egress (no addon) | $1.22 | $1.52 | $0.12 | $0.06 | **$2.92** | $17.08 | **unverified** (local sizing verified; prices as supplied) |
| Recommended service 0.2 / 512 MB, 1 GB disk, 2 GB egress (no addon) | $2.43 | $3.04 | $0.12 | $0.12 | **$5.72** | $14.28 | **unverified** |
| Service + Postgres addon 0.1 / 256 MB, **`D=1 GB`**, 3 GB egress | $3.65 | $4.56 | $0.23 | $0.18 | **$8.62** | $11.38 | **unverified** (1 GB addon disk may not be offered) |
| Same, **`D=4 GiB`** claimed minimum, 3 GB egress | $3.65 | $4.56 | $0.58 | $0.18 | **$8.97** | $11.03 | **unverified** (4 GiB minimum not checked in dashboard) |
| 0.5 vCPU / 1 GB service + 0.2 / 512 MB addon, 10 GB disk, 10 GB egress | $7.30 | $9.12 | $1.17 | $0.60 | **$18.18** | $1.82 | **unverified** |

All provider-side limits (free pool availability, addon plan sizes, managed TLS inclusion, egress allowance, backup destination availability, region) are **unverified** because no dashboard/CLI authentication was available. Local sizing numbers above are measured locally, not verified in dashboard/CLI.

## 6. READ-ONLY pledge

No Northflank resource was created, changed or deleted. No credentials were printed, stored or baked into an image. The CLI image contains only the CLI and its runtime; the only mounted directory is `$HOME/northflank-config`, outside the repository.
