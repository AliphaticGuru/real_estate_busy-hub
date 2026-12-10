# Progress

Update this file at the end of every work session, before committing.

## Current focus
Demo HTTPS/proxy fix on branch `demo-https-headers` (from `main`): Caddy now preserves the host ingress's forwarded headers, demo Laravel trusts only the Caddy loopback hop, and `APP_FORCE_HTTPS` keeps generated URLs on https; `/ready` is the recommended Northflank readiness check while `/up` stays liveness. Four commits pushed; CI run **48639025255** concluded **success**. No deploy or Northflank work applied; U3 not started.

## Checklist
- [x] Laravel scaffolded
- [x] Git initialised and first commit
- [x] Docker setup (Dockerfile, dev compose, /up health check)
- [x] Auth and roles (starter kit, role enum, seeders, tests)
- [x] Database schema and models (companies, professionals, listings, verification checks, audit log, inquiries)
- [x] Listings: public list with filters, detail page, WhatsApp button
- [x] Verification workflow: verifier dashboard, checklist, badge display
- [x] Partner profiles and inquiry forms
- [x] Static/content pages: fees, verification process, blog
- [x] GitHub Actions CI (tests against Postgres service container)
- [x] Production deploy files (docker-compose.prod.yml, Caddyfile, deploy workflow, backup script)
- [x] UI layouts: public layout, mobile navigation, footer
- [x] Auth and profile restyle with shared Blade components
- [x] UI foundation: landing page and role dashboards (README last)
- [x] Inquiry management: list, detail, status transitions with audit
- [x] Inquiry email notifications: queued recipient mail, spam protection
- [x] Professional consultations: public verified profiles and consultation requests
- [x] Pre-launch hardening: seeders, email verification, passwords, error pages, legal, env hygiene (stage 2 fixes applied; infra items open)
- [ ] Brand and UI shell (U1-U3)

Checkpoint (b) verified: user_id on inquiries, policy split, 11 inquiry tests, isolated test database.

## Checkpoint (c): Public layout
- Public pages use `<x-public-layout>` / `layouts/public.blade.php`, with one `@livewireStyles`/`@livewireScripts` pair; the footer is brand/tagline only.
- Mobile nav uses Alpine; the fixed header is visible by default with an optional persisted auto-hide after 2250ms idle once scrolled.
- Bunny fonts removed; Node 22 build emits 0 `.woff` assets.
- Full suite after this checkpoint: 105 passed.

## Stage 2: Authenticated UI
- Added the `brand` palette and repaired `input`, `button`, `card`, `alert`, `page-header`.
- Restyled the authenticated nav, app/guest layouts, six auth pages, profile page and partials; Volt logic untouched.
- Auth/profile tests assert `config('app.name')` and `wire:model` bindings; guests redirect from `/dashboard` and `/profile`.
- Full suite after this stage: 106 passed.

## Stage 3: Landing page
- `welcome.blade.php` is server-rendered with `<x-public-layout>`: hero, verification steps, three service arms, trust points, featured listings, partner placeholders.
- `layouts/public.blade.php` accepts an optional `head` slot for meta/OG tags; no external fonts or images.
- Featured section queries published + verified listings, eager loads images/company, and shows an empty state.
- `LandingPageTest` covers render, CTAs, verified-only filtering and the empty state; 109 passed overall.

## Stage 4: Role dashboards
- One `/dashboard` route now uses `DashboardController` and `App\Dashboard\DashboardData`; the service switches on role and returns counts plus recent rows, and aborts 403 when no role is assigned.
- super_admin gets company/listing/inquiry counts, the verification breakdown and the five latest audit entries; verifier gets the waiting counts and five oldest listings; company, professional and customer get scoped status counts and their five most recent inquiries.
- Company inquiries are scoped through `listing.company_id`; professional through `professional_id`; customer through `user_id`. The Blade view contains no queries and renders only the service payload.
- Empty states cover every list; only existing routes are linked, and unfinished actions are disabled "Coming soon" items. `DashboardDataTest` and `DashboardTest` cover all roles and the second-company isolation case.

## Inquiry flow fix (branch `inquiry-flow`)
- Public listing and inquiry routes now use explicit `{listing:slug}` binding: `listings.show`, `inquiries.create` and `inquiries.store`. `ListingController@show` accepts a `Listing` and aborts 404 unless it is published.
- `InquiryController` keeps a single published guard, assigns `user_id` only from the authenticated user, and redirects to the listing with a success `status`.
- The inquiry form uses the shared `x-input`, `x-button` and `x-input-error` components, shows for authenticated users.
- Published listing pages show a 44px "Request an inspection or consultation" action next to WhatsApp; `x-button` now renders an anchor when `href` is supplied.
- `InquiryTest` covers published/draft create pages, the detail-page link, guest submissions, authenticated customer ownership plus `DashboardData` visibility, and ignoring a posted `user_id`.

## Listing detail actions and README (branch `listing-buttons-readme`)
- The published listing detail page places "Inquire" and "WhatsApp" directly below the company name in one left-aligned, wrapping row. Both keep the 44px tap target, and `grow` makes each action fill the row when they wrap.
- "Inquire" carries `aria-label="Request an inspection or consultation"` so the shorter visible label does not reduce the accessible name.
- `README.md` now documents the project, Phase 1 scope and status, the verified local setup, demo accounts, tests, Pint, asset builds, troubleshooting, project structure, environment variables and deployment files.
- README setup commands were run on this checkout; clone and `cp .env.example .env` were not run because the repository and local `.env` already existed.

### Handoff notes
- All UI-foundation work, including the README rewrite, is complete and awaiting review.
- Root cause of the earlier inquiry bug: listing routes bound `{listing}` by `id`, so slug URLs caused `SQLSTATE[22P02] invalid input syntax for type bigint`; explicit `{listing:slug}` binding fixes both the detail and inquiry routes.
- Full suite: 130 passed (410 assertions); Node 22 build clean with 0 `.woff` assets.
- Pint passes for every file touched by the recent work; repository-wide `pint --test` still reports 7 pre-existing style issues outside these changes.
- Caddy uses `tls internal` and serves `https://localhost` (see DECISIONS).
- `public/hot` is absent, so `public/build` assets are what the browser loads.

## Inquiry management (branch `inquiry-management`)
- `inquiries.show` and `inquiries.status.update` authorize through `InquiryPolicy` via `$this->authorize('view'|'update', $inquiry)`; `App\Http\Controllers\Controller` now uses `AuthorizesRequests` (the previous empty base caused `Call to undefined method App\Http\Controllers\InquiryController::authorize()`).
- List scoping stays in `Inquiry::viewableBy()` and the `whereViewableBy()` query scope; `InquiryController@index` delegates to it, so the list contains exactly the inquiries the policy allows to be viewed.
- `test_inquiry_list_scope_agrees_with_policy_view` proves the list scope and policy agree for super_admin, company, professional, customer and verifier; all existing denial tests still pass and none were removed or weakened.
- Removed the unrequested `database/seeders/TownSeeder.php` and its `DatabaseSeeder` reference; `DatabaseSeederTest` predates this branch (`faa67b2`).
- `app/Models/User.php` is unchanged from `main`: the `booted()` hook only fills a null `role_id` with Customer; registration assigns the role explicitly.
- Full suite: 157 passed (518 assertions); `pint --test` passes 109 files.

## Inquiry email notifications (branch `inquiry-notifications`)
- Status controls on `inquiries.show` are now real forms: `method="POST"`, `@csrf`, `@method('PATCH')`, a hidden `status` field and a submit button. The previous `method="PATCH"` form made browsers fall back to GET, which produced `The GET method is not supported for route inquiries/{id}/status`.
- Valid transitions live in `InquiryStatus::allowedTransitions()` and both the show page and `updateStatus` use them; the page offers only the transitions available from the current status.
- Added the queued `App\Notifications\InquiryReceived` (mail only, `ShouldQueue`, `afterCommit`) and `App\Services\InquiryNotifier`. Recipient precedence is the professional's user email for professional inquiries, then the listing company email; a missing email logs a warning and skips silently.
- The controller wraps the notifier call in `try/catch (Throwable)` and logs a warning, so a mail or queue failure never breaks the inquiry submission.
- Spam protection: `throttle:5,1` on `inquiries.store` with a friendly `resources/views/errors/429.blade.php`, and a hidden `website` honeypot that silently discards filled submissions before validation.
- `docker-compose.yml` and `docker-compose.prod.yml` now run a `queue` service (`php artisan queue:work --tries=3 --max-time=3600`, `restart: unless-stopped`) with a worker-specific healthcheck. Prod `QUEUE_CONNECTION` changed from `redis` (no redis service) to `database`.
- README documents the mail/queue environment variables, the worker command and a free-tier Brevo SMTP option without secrets.
- Bug 2 proof: a real HTTP inquiry queued one job; the compose `queue` service delivered it, and `storage/logs/laravel.log` shows `To: hello@acme-realty.test`, the listing title, type, first name, message excerpt and the `inquiries.show` button, with zero occurrences of the submitter's phone or email.
- Full suite: 167 passed (590 assertions); `pint --test` passes 112 files; Node 22 build passes (CSS 39.55 kB, JS 0.00 kB from an empty `app.js`); both compose files validate.

### Handoff notes (inquiry-notifications)
- `docker-compose.yml` runs `queue` alongside `app`, `db` and `caddy`; the queue container is healthy and processes jobs automatically.
- Local mail stays `MAIL_MAILER=log`; switch to SMTP through environment variables only.
- Prod still sets `CACHE_STORE=redis` and `SESSION_DRIVER=redis` with no redis service (pre-existing, outside this item); only `QUEUE_CONNECTION` was moved to `database` because the worker needs a real backend.
- Tests use `Notification::fake()`; the full suite and Pint were run after the final code change.

## Professional consultations (branch `professional-consultations`)
- Added a nullable unique `professionals.slug`, backfilled from each user's name with collision suffixes, and auto-generated on `Professional::creating`. Public professional routes bind `{professional:slug}`; null or unknown slugs 404 instead of exposing ids.
- `ProfessionalController@index/show` lists only professionals with `credentials_verified_at`, supports `?type=`, and links the company and credentials. The profile shows a 44px "Request consultation" action and never renders the professional's email or phone.
- `InquiryController@createForProfessional/storeForProfessional` reuse the honeypot, shared validation and `InquiryNotifier`; `type` is forced to `consultation`, `listing_id` null, `professional_id` from the route and `user_id` only from the authenticated user. The listing form keeps its type selector; both forms share `inquiries/partials/fields.blade.php`.
- `InquiryReceived` prints `Professional: <name>` for professional inquiries instead of a listing line, and still excludes the submitter's phone and email.
- Public nav/footer link to "Partners"; company profiles list their verified professionals only. `DemoSeeder` seeds Ada Okafor (verified lawyer at Acme Realty), Tunde Bello (verified architect) and Ngozi Eze (unverified engineer).
- Tests: `ProfessionalProfileTest`, `ProfessionalInquiryTest` and `ProfessionalSlugMigrationTest`; full suite 191 passed (713 assertions), `pint --test` passes 117 files, Node 22 build clean.
- `migrate:fresh --seed` and a path-scoped rollback/re-migrate were run on the dev database; the migration removed and re-added `slug` and regenerated all three seeded slugs.
- Targeted rollback note: `migrate:rollback --path=<single migration>` still lists the other migrations in the same batch as "Migration not found"; they stay applied and only the targeted migration rolls back.

### Handoff notes (professional-consultations)
- All requested behaviour is implemented and verified on this branch; nothing was started beyond the current focus.
- The only WhatsApp action on a professional profile uses the platform number from `config('services.whatsapp.number')`; users without a configured number see only the consultation action.
- The existing `DatabaseMigrationsTest` (`--step 8`) now also exercises the slug migration down/up and still passes. 

## Pre-launch hardening stage 2 (branch `prelaunch-app-fixes`)
- Environment-guarded demo seeders: `DatabaseSeeder` seeds demo users/professionals/listings only in the `local` or `testing` environments; other environments run `RoleSeeder` only. Added `php artisan app:create-admin` (interactive or `--force`, refuses non-interactive use without `--force`).
- Email verification: `App\Models\User` implements `MustVerifyEmail`; `/profile` protected with `auth, verified` (dashboard and inquiries already were). Unverified users redirect to the verification notice; new registrations send the verification notification via the `Registered` event.
- Password policy: `AppServiceProvider` sets `Password::defaults()` (min 10, letters, mixed case, numbers, `uncompromised()` only in production).
- Error pages and crawling: styled `errors/403|404|419|500|503` views, server errors standalone HTML, `noindex, nofollow` in app/guest layouts, `GET /robots.txt` and `GET /sitemap.xml` (cached 1 hour).
- Legal pages and consent: `/privacy`, `/terms`, `/complaints` with draft notices, footer links, inquiry consent lines linking to `/privacy`.
- Environment hygiene: `.env.example` (`APP_NAME="Verifyhaus Afrika"`, placeholder `MAIL_FROM_ADDRESS`, http-friendly defaults), added `.env.production.example`, added `php artisan prelaunch:check`.
- Full suite: 226 passed (816 assertions); Pint passes 125 files; Node 22 build passes; `git fsck --full --no-reflogs` clean (no errors); `git status --short` empty.
- Commits on `prelaunch-app-fixes`: `f9c208f`, `db85ed1`, `5b89dab`, `635747d`, `5ff3fd1`, `3601814`.
- Handoff: infrastructure items stay open (proxy topology, trusted proxies, deploy workflow, backups, 2FA, retention); owner decisions required before launch. Stop here and wait for decisions.

## Email verification auto-detection (branch `verify-email-polling`)
- Updated AGENTS.md reporting rules: all npm/node commands run in Docker (`node:22-alpine3.24`) with `--network host` on ECONNRESET; `SESSION_SECURE_COOKIE` belongs in `.env.production.example` only. Commit `042b18e`.
- Removed `SESSION_SECURE_COOKIE=true` from `.env.example` (and local `.env`) so it works over `http://localhost:8000`; kept it in `.env.production.example`. Commit `472f814`.
- `resources/views/livewire/pages/auth/verify-email.blade.php`: the page wrapper now has `wire:poll.5s.visible="checkVerified"`. `checkVerified()` re-reads the authenticated user with `fresh()` and redirects to the dashboard via `redirectIntended()` only once `hasVerifiedEmail()` is true; the same guard runs on mount so an already-verified visitor is redirected immediately. The status line uses `aria-live="polite"` and changes from "Waiting for confirmation..." to "Email verified, redirecting..." just before the redirect.
- Resend and log out are unchanged; the poll only reads state — the signed link still does the verifying. `verification.verify` keeps its `throttle:6,1` middleware.
- Tests added to `EmailVerificationTest`: unverified poll does not redirect; database-verified user poll redirects; verified visitor redirected (Volt and HTTP); rendered page contains the wire:poll attribute and status region; resend sends the notification; signed-link throttle is unchanged.
- Full suite: 233 passed (833 assertions); Pint passes 125 files; Node 22 build via Docker command passes; `git fsck --full --no-reflogs` clean; `git status --short` empty.
- Handoff: implementation and checks complete; no further items started. Stop and wait for review.

## Verification resend throttle (branch `verify-resend-throttle`)
- `sendVerification()` in `resources/views/livewire/pages/auth/verify-email.blade.php` now uses `RateLimiter` with a per-user key (`verify-email-resend:<user id>`), allowing 3 sends per 600 seconds. The signed verification link still does the verifying and its `throttle:6,1` route middleware is unchanged.
- When the limit is hit, no notification is sent; a warning explains "Too many verification emails. Please try again in <seconds> seconds." A successful resend shows the short "Verification link sent." confirmation via a rendered alert.
- The resend button carries `wire:loading.attr="disabled"` so it cannot be clicked again while the Livewire request runs. Polling and verified-user redirects are untouched.
- Tests added to `EmailVerificationTest`: first three resends send, fourth is limited and shows the message, the limit is isolated per user, and it resets after 11 minutes via `travel()`. Existing verification/polling tests still pass.
- Full suite: 237 passed (845 assertions); Pint passes 125 files; `git fsck --full --no-reflogs` clean; `git status --short` empty.
- Handoff: implementation and checks complete; no further items started. Stop and wait for review.

## Production infrastructure, checkpoint A (branch `infra-prod`)
- One multi-stage `Dockerfile`, two production images: `app` (PHP-FPM as `www-data`, `composer install --no-dev --optimize-autoloader` in a build stage, no `.env` in the image) and `caddy` (`public/` baked in, no shared volume). `docker-compose.prod.yml` runs app, queue, db and caddy from those two images; only Caddy publishes 80/443 and no Redis is used (sessions, cache and queue are on Postgres).
- Networks and proxies: the compose network is fixed at `172.28.0.0/24` and Caddy is pinned to `172.28.0.10`; `TRUSTED_PROXIES=172.28.0.10` names that single address instead of the whole Docker range.
- Live measurement through `php_fastcgi` (throwaway `public/ip.php` copied into the running containers, never committed):
  - through Caddy: `REMOTE_ADDR=172.28.0.1`, `X-Forwarded-For=172.28.0.1`, `request_ip=172.28.0.1` (172.28.0.1 is the Docker gateway that Caddy sees as the client for a host request);
  - client sends `X-Forwarded-For: 203.0.113.9` to Caddy: the header is replaced, all three values stay `172.28.0.1`;
  - untrusted FastCGI proxy at `172.28.0.5` forwarding `X-Forwarded-For: 203.0.113.9`: `REMOTE_ADDR=127.0.0.1`, `request_ip=127.0.0.1`, so the spoofed header is ignored;
  - the host cannot reach the app container at all (`localhost:9000` refused, `172.28.0.3:9000` times out), so FPM has no public HTTP path.
- `TrustedProxiesTest` covers the wildcard/empty guard, a spoofed header from an untrusted address, a real header from a trusted address, and per-client inquiry throttle buckets. `prelaunch:check` now also fails on `TRUSTED_PROXIES=*`/empty, a missing `APP_KEY`, and `MAIL_MAILER` of `log`/`array`.
- Found only by running the real stack, all fixed: an empty `listen.allowed_clients` in the FPM pool dropped every FastCGI connection; the `@php path *.php` Caddy matcher never reached Laravel (404 on `/` and `/up`); `apk del .build-deps` also removed the runtime libraries so `intl`, `gd`, `zip` and `pdo_pgsql` failed to load; `intl` needs `-j1`; `opcache` is already compiled into the official image.
- Checks: 244 passed (861 assertions), Pint 126 files, `docker compose -f docker-compose.prod.yml config --quiet` exit 0, `git fsck --full --no-reflogs` reports dangling objects only, `git status --short` empty.
- Handoff: checkpoint A committed and pushed (`10e95e8`, `38e88ad`, `b2b8179`). Checkpoint B (deploy workflow) not started; the rehearsal stack was taken down, the dev stack is running.

## Production infrastructure, checkpoint A.1 (branch `infra-prod`)
- Caddy now sets security headers (`Strict-Transport-Security max-age=31536000`, `X-Content-Type-Options nosniff`, `Referrer-Policy strict-origin-when-cross-origin`, `X-Frame-Options SAMEORIGIN`, minimal `Permissions-Policy`), removes `Server`/`X-Powered-By`/`Via` headers, denies dotfiles and non-webroot paths (`/.env`, `/.git/config`, `/storage/*`, `/vendor/*` all return 404) and caps bodies at 2 MB.
- Hashed `/build/*` assets get `Cache-Control: public, max-age=31536000, immutable`; all other responses get `no-store`; Laravel's own `no-cache, private` duplicate header was fixed with the `>` overwrite operator.
- Production `LOG_CHANNEL=stderr` (also set in the prod compose), so `docker compose logs` carries it and no log volume is needed.
- Live proofs: `/` and `/build/assets/app-D9Uh1YX6.css` HEAD returns the expected headers; denied paths all 404; a 3 MB POST returns HTTP 413; HSTS and `max_size` confirmed via `caddy adapt`.
- Inquiry submitted end to end (seeded demo listing, throttled POST): inquiry row written, notification processed by the queue, zero personal-data markers in `docker compose logs` app/queue at `LOG_LEVEL=warning`.
- Throttle proof with two source addresses on the Docker network: client `172.28.0.20` → 404,404,404,404,404,429; client `172.28.0.21` → 404,404 (own bucket).
- Images contain no `.env` and no `.git`; app runs as `www-data` and can write `storage/` and `bootstrap/cache/`; compose reads `APP_KEY`/`DB_PASSWORD` from env_file with no defaults.
- Handoff: A.1 hardening done, checks green, next is checkpoint B (deploy workflow).

## Brand and UI shell, tasks 1-3 (branch `brand-ui`)
- Task 1 (brand rename): `APP_NAME="Verifyhaus Afrika"` in `.env.example` and `.env.production.example` (local `.env` updated likewise); README, `docs/ai/PRELAUNCH.md` and this file updated; the prelaunch check production config now uses `Verifyhaus Afrika`. Views, mail, meta/OG tags and titles already sourced the name from `config('app.name')`, so no hardcoded brand strings remain in tracked files; kept identifiers (`busy-hub` paths, `busyhub` user/database, `@busyhub.test` seeded emails).
- Task 2 (unified navbar): one `<x-site-nav>` anonymous Blade component renders the fixed header used by `layouts/public`, `layouts/app` and `layouts/guest`; shared links for everyone (Listings, Partners, Fees, How verification works, Blog), auth-aware Dashboard (verified only) + Inquiries (allowed roles), avatar menu with logout via the new `layout.logout` Volt component mounted only in the `@auth` branch; the public auto-hide header (toggle + `public-nav-autohide`) was removed; later refinements (compressed mobile spacing, in-line login actions, outside-click menu collapse, logo → home) applied after the task-2 checkpoint.
- Task 3 (avatar, footer, pages): `<x-avatar>` component added (deterministic palette colour from the user id, uppercase initial from name with email fallback, `aria-hidden` letter + `role="img"`/`aria-label` label, contrast ≥ 4.5:1 against white verified in `AvatarTest`); one `<x-site-footer>` component renders the footer with `mt-auto` and the copyright line last, used by all three layouts, with info links regrouped under **Support** (About, Contact, Feedback) and **Company** (Mission, Vision, Blog, Services, Partners); the two groups sit side by side at every width and the links inside each group are stacked below `xl` and inline from `xl` up; new public pages `/about`, `/mission`, `/vision`, `/services`, `/contact`, `/feedback` added with the draft notice; sitemap updated; `CONTACT_EMAIL` added to config/services, `.env.example` and `.env.production.example`.

Checkpoint 1 (tasks 1-2) checks: full suite 249 passed (877 assertions), Pint PASS 127 files, Node 22 build OK, `docker compose -f docker-compose.prod.yml config --quiet` exit 0, `git fsck --full --no-reflogs` exit 0, `git status --short` empty; task 1 commit `0f8476d`, task 2 commit `aefd96f`.

Checkpoint 2 (task 3) checks: full suite **264 passed (962 assertions)** (0 failed; +15 tests: AvatarTest 5, SiteFooterTest 4, StaticContentTest +6 new pages), Pint PASS 129 files, Node 22 build OK, `docker compose -f docker-compose.prod.yml config --quiet` exit 0, `git fsck --full --no-reflogs` exit 0, `git status --short` empty.

## U1.1 review fixes (branch `brand-ui`)
- Footer: groups sit side by side at every width; links inside each group stack (block) below `xl` and go inline from `xl` up (`xl:flex-row xl:gap-4`). Tests assert both group labels/order (Company before Support, links in order) and that only closing tags follow the copyright before `</footer>`.
- Copy: About and Services reworded against code enforcement. `ListingController` filters only `status = Published` (no verification gate), so "every listing is checked by a verifier before it goes live" was changed to "verified listings ... before they are featured"; professional review claim kept because `ProfessionalController` and `InquiryController::ensureVerifiedProfessional` enforce `credentials_verified_at`.
- WhatsApp: shared `App\Services\WhatsApp::link()` strips non-digits and `rawurlencode`s the message; contact and feedback use it and hide the link when no number is set; `InquiryController::show` also reuses it. Tests use `+234 800 000 0001` and assert `https://wa.me/2348000000001?text=...`.
- Avatar: palette lives in `config/avatar.php`, read by both `components/avatar.blade.php` and `AvatarTest`; the contrast test iterates that source; the two-user distinctness test was replaced with a 50-user palette membership/variation test that cannot flake.
- Indigo classes: all 36 `indigo-*` utility classes in `resources/views` replaced 1:1 with `brand-*` tokens; the `text-brand-70000` typo in the footer legal links was fixed to `text-brand-700`.
- Avatar menu routes: Profile (`route('profile')`) and logout (Livewire action) exist; the theme entry is a non-clickable "coming soon" placeholder; no dead routes. Settings arrives in U2.

U1.1 checks: full suite **267 passed (1048 assertions)**, Pint PASS 131 files, Node 22 build OK, `docker compose -f docker-compose.prod.yml config --quiet` exit 0, `git fsck --full --no-reflogs` exit 0 (dangling objects only), `git status --short` empty.

- Handoff: U1.1 fixes complete and pushed; stop for the browser check; U2 not started.

## Stage U2: profile, settings and theme (branch `profile-theme`)
- Branch base: `main` was fast-forwarded to `brand-ui` (U1 + U1.1, `a992cd5..002c90d`) and pushed, then `profile-theme` was created from `main`.
- Profile: identity card shows the `<x-avatar>` preview, read-only role label and the deterministic palette colour; colour selection moved to `App\Services\AvatarPalette::colorFor()`; existing Volt name/email, password and delete forms kept (changed email still clears `email_verified_at`).
- Settings: new authenticated + verified `/settings` page with Appearance (theme control), Notifications and Account sections, linked from the avatar menu; robots disallows it.
- Notifications: `users.notify_inquiries` boolean defaults true, with a rollback test. `InquiryNotifier` skips email for professionals whose user opted out and for company inquiries whose company owner (earliest linked user) opted out; no preference means notify as before. `Notification::fake()` tests cover both roles.
- Theme: Tailwind v4 `@custom-variant dark`, semantic tokens (surface, surface-muted, text, text-muted, border, brand) with `.dark` overrides; 412 hardcoded white/gray utilities replaced across views; status badges, alerts, placeholder cards and form inputs have dark variants. Standalone 500/503 pages use plain `@media (prefers-color-scheme: dark)` CSS.
- Theme script: `localStorage.theme` (light/dark/system, default system) applied in the `<head>` of all three layouts before paint, follows OS changes in system mode, sets `color-scheme`, re-applies on `livewire:navigated`. A single three-state button (white = light, black = dark, half white/black = system) cycles light → dark → system in the nav bar at every width and in Settings; it was removed from the footer, the mobile menu and the avatar dropdown. The avatar is no longer hidden below `sm`: it renders beside the theme button and hamburger.

U2 checks: full suite **290 passed (1184 assertions)**, Pint PASS 135 files, Node 22 build OK (CSS 42.12 kB), `docker compose -f docker-compose.prod.yml config --quiet` exit 0, `git fsck --full --no-reflogs` exit 0 (dangling objects only), `git status --short` empty.

- Handoff: U2 implementation and checks complete; stop for the 360px light/dark/system browser check; U3 (forms) not started.

## U2 review (branch `profile-theme`)
- Notification copy on `/settings` now states exactly who the toggle affects per role (professional: own email; company: only when the user is the earliest linked company user, i.e. owner; other roles: no inquiry emails). Recipient behaviour was **not** changed; it awaits approval. Tests cover the copy for all three cases and a non-owner company user whose preference does not change delivery.
- Theme head script: both `localStorage.getItem` and `localStorage.setItem` are wrapped in `try/catch`; blocked storage falls back to `system` and never throws. Shared by all three layouts; a test asserts both guards and the system fallback.
- Colour audit: `grep -rnE "indigo|gray-[0-9]|bg-white|text-black" resources/views` → 0 hits. Remaining colours are intentional brand/status colours, all with explicit dark variants or documented as mode-swatch/overlay/standalone CSS.
- Focus states: settings/profile inputs and buttons and the single theme button use `focus:ring-brand`. The three-state theme button uses a dynamic `aria-label` (not `aria-pressed`, which is binary) computed from `localStorage` at load time, so its announced state reflects the stored value after reload.

U2 review checks: full suite **290 passed (1184 assertions)**, Pint PASS 135 files, Node 22 build OK (CSS 42.12 kB), prod compose config exit 0, fsck exit 0 (dangling objects only), status empty.

- Handoff: send the proposed recipient change for approval; no U3 work.

## Demo image target (branch `demo-target`)
- Local base-image search: `php:8.5-fpm-alpine`, `caddy:2-alpine`, `composer:2`, `node:22-alpine3.24`, `postgres:15-alpine` available; no FrankenPHP image locally. Chose Caddy + PHP-FPM under `supervisord` to reuse the existing vetted stages/extensions and mirror production behaviour, with TLS left to the host ingress.
- New `demo` Dockerfile target: non-root (`www-data`), no `.env` baked in, plain HTTP on `$PORT` (default 8080), `/up` healthcheck, two PHP-FPM workers, Caddy static root + FastCGI, `supervisord` for both processes. `.github/workflows/deploy.yml` adds a build-only demo image step with the same SHA tag as `app`/`caddy`; trigger remains `workflow_dispatch` with `dry_run` defaulting to true.
- Env-only config: pgsql `DB_EMULATE_PREPARES` for transaction poolers, separate `migrate` connection via `DB_MIGRATE_*`, `Session/Cache/Queue` drivers, SMTP mail, `TRUSTED_PROXIES` list or demo-only `*` with `prelaunch:check --profile=demo` warnings. Release script: check → `migrate --force --database=migrate` → config/route/view cache → start, failing fast with clear messages. No seeding; `app:create-admin --force` requires `ADMIN_EMAIL`, rejects `@busyhub.test`, generates a one-time random password.
- Cron: `queue:work --stop-when-empty --max-time=50` and `schedule:run` documented; `routes/console.php` schedules the short worker each minute and encrypted `backup.sh` daily at 02:15 in `BACKUP_MODE=direct` against the host database.
- Local proof: built `busy-hub-demo:proof`, ran it with a throwaway Postgres 15 at a 512 MB cap using pooler-style env; `/up` 200, Livewire registration, verification via log-mailer link, published listing, inquiry submission, queue command processed `InquiryReceived`, `schedule:list` showed both jobs, direct and GPG-encrypted backups produced. Memory: ~81 MiB idle → ~90 MiB (17.7% of 512 MiB) under 300 requests at 20-way concurrency, all 200.
- Repository repair approved by owner: corrupt loose blob from U1 history was quarantined, restored byte-for-byte from origin, and stale reflog entries expired; both fsck variants are clean (dangling only).

Demo checks: full suite **274 passed (1070 assertions)**, Pint PASS 132 files, Node 22 build OK (CSS 39.61 kB), prod compose config exit 0, `actionlint` exit 0, `git fsck --full` and `git fsck --full --no-reflogs` exit 0 (dangling only), `git status --short` empty.

- Handoff: demo-target complete; nothing deployed and no provider-specific code; stop after push and branch/hash comparison.

## Merge `main` into `demo-target`
- `git merge main` had exactly two conflicts, both documentation: `docs/ai/PROGRESS.md` and `docs/ai/DECISIONS.md`. No code, view, Dockerfile or workflow conflicts. README and env examples auto-merged; both sides' content retained in chronological order (U2 sections before demo section), with no decision or checklist item dropped.
- Rebuilt `busy-hub-demo:merged` from the merged tree: `/up` 200, registration, verification via log mailer, published listing via tinker, inquiry submitted, queue command processed `InquiryReceived`, 300 requests at 20-way concurrency all 200, memory ~85 MiB idle → ~92 MiB (18% of 512 MiB). Built CSS contains dark theme tokens: `grep -c "\.dark" public/build/assets/*.css` → 1 line, `grep -o` → 103 occurrences.
- Merge checks: full suite **297 passed (1206 assertions)** (U2 290 + 7 demo tests), Pint PASS 136 files, Node 22 build OK (CSS 42.19 kB), prod compose config exit 0, `actionlint` exit 0, fsck exit 0 (dangling only), status empty.

- Handoff: merged demo-target complete and checked; push and stop.

## Northflank readiness and demo safety (branch `northflank-readiness`)
- `docs/ai/NORTHFLANK.md` keeps every provider limit **unverified** and adds: Sandbox behaviour at the $20 pool undocumented in the sources found; card requirement disputed between two pricing-page snapshots; claimed 4 GiB Postgres disk minimum conflicts with the 1 GB proposal until dashboard/CLI is checked. Postgres disk is now a parameter with both `D=1 GB` (~$0.12/mo) and `D=4 GiB` (~$0.47/mo) costed.
- Health check start period: at least **120 s**, explained by local cold starts of 32 s (0.2 vCPU) and 82 s (0.1 vCPU); new section “Deploys cause about a minute of downtime on the Sandbox: when to deploy” (provider behaviour marked unverified).
- Demo safety implemented: `config/demo.php` detects `APP_ENV=demo` or `DEMO_MODE=true`; a visible “Demo environment, sample data” banner renders in all three layouts; global `DemoHeaders` middleware sends `X-Robots-Tag: noindex, nofollow`; `/robots.txt` sends `Disallow: /`; `DemoMailGuard` forces the `log` mail transport unless `DEMO_MAIL_ENABLED=true`. None of it appears when demo mode is unset. 9 tests cover banner, headers, robots, mail guard.
- `php artisan demo:seed-content` adds labelled Sample companies, one verified and one pending listing, and professionals whose `.test` users have random unknown passwords; it refuses unless `DEMO_MODE=true` and is idempotent. Demo logins come only from `app:create-admin`. 3 tests cover refusal, labelling and idempotency.
- Mail: Resend/Laravel SMTP docs checked (`smtp.resend.com`, port 587 STARTTLS / 465 implicit TLS, user `resend`, API key as password, verified domain required); `MAIL_TIMEOUT` defaults to 10 s so `QUEUE_CONNECTION=sync` cannot hang on an unreachable SMTP host.
- Node build needed a clean retry: transient network errors and a missing optional `lightningcss-linux-x64-musl` binary were resolved inside Docker only (`npm install --no-save lightningcss-linux-x64-musl@1.33.0`); no repository dependency files changed.

Checks: full suite **310 passed (1266 assertions)**, Pint PASS 142 files, Node 22 build OK (CSS 42.44 kB), prod compose config exit 0, `actionlint` exit 0, `git fsck --full --no-reflogs` exit 0 (dangling only), `git status --short` empty.

- Handoff: proposal not applied on Northflank; push and stop for approval.

## Release logging and build identity (branch `release-logging`)
- `docker/demo/release.sh` logs a UTC timestamp before and after config check, database connectivity, migrate, cache and process start; at startup it prints PHP and Laravel versions, `APP_ENV`, `DEMO_MODE=set|unset` and `build <short sha> built <time>`.
- New `app:wait-for-db --attempts=30 --sleep=2` uses the `migrate` connection; each failure prints host, port, database, username and the sanitised driver error (password replaced), then exits 1 with `database not reachable at <host>:<port>`.
- Build identity: `GIT_SHA` and `BUILD_TIME` args in the `app` and `demo` targets write `/var/www/html/.build-info` (outside the web root, never `.env`); `app:build-info` prints it; deploy workflow passes both from the commit SHA. Tests prove the command output and that the value is absent from rendered pages and headers.
- Local proof with `busy-hub-demo:release-log` built with a test SHA: unreachable host `nonexistent.invalid:5432` produced 3 bounded retries, final `database not reachable at nonexistent.invalid:5432`, exit 1, zero password hits; with throwaway Postgres the full path reached `/up` 200 in 14 s with every step logged.
- Tests: 5 new (2 build-info, 3 wait-for-db/release-script).

Checks: full suite **315 passed (1300 assertions)**, Pint PASS 146 files, Node 22 build OK (CSS 42.44 kB), prod compose config exit 0, `actionlint` exit 0, `git fsck --full --no-reflogs` exit 0 (dangling only), `git status --short` empty.

- Handoff: release logging complete and checked; push and stop.

## CI repair (branch `ci-fix`)
- Reproduced failure #17 at `ba6647e` in a fresh `/tmp` clone (no `.env`, `vendor`, `node_modules` or `public/build`), with PHP 8.5.7 + the full `ci.yml` extension list and a `postgres:15-alpine` service using the same `POSTGRES_DB`/`USER`/`PASSWORD`, reachable at `127.0.0.1:5432`. `php artisan test` gave **1 failed, 317 passed**; first error: `SQLSTATE[42P01]: Undefined table: 7 ERROR: relation "listings" does not exist` at `tests/Feature/AppBuildInfoCommandTest.php:34`, where the test requests `/` without migrating the empty test database.
- Root fix: added `Illuminate\Foundation\Testing\RefreshDatabase` to `AppBuildInfoCommandTest`. No test, assertion or CI step was deleted, skipped or weakened. After emptying `busy_hub_testing` again, the same CI-style commands gave **318 passed (1307 assertions)** and Pint PASS 146 files.
- `ci.yml` now triggers on all pushes and pull requests, uses `permissions: contents: read`, pins `actions/checkout@v6.1.0`, `shivammathur/setup-php@2.40.0` and `actions/setup-node@v7.2.0`, keeps PHP 8.5 with the original extension list, uses Node 22 for `npm ci`/`npm run build`, adds a Pint check, and sets every app/DB/`DB_MIGRATE_*`/cache/session/queue/mail variable explicitly. The Postgres service stays named `postgres` on `127.0.0.1:5432` with `busy_hub_testing`/`busyhub`/`secret`.
- Env comparison: `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, locales, `APP_MAINTENANCE_DRIVER`, `BCRYPT_ROUNDS`, log vars, `DB_URL`, `DB_SSLMODE`, `DB_EMULATE_PREPARES`, `DB_*`, `DB_MIGRATE_*`, `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION`, `BROADCAST_CONNECTION`, `FILESYSTEM_DISK`, `MAIL_*`, Pulse/Telescope/Nightwatch flags are set in CI; `APP_KEY` is generated by the existing CI step. `DB_DATABASE`/`DB_MIGRATE_DATABASE` = `busy_hub_testing`, matching `phpunit.xml` and `tests/TestCase.php`.
- Checks: full suite **318 passed (1307 assertions)** in PHP 8.5 with clean vendor, Pint PASS, Node 22 build OK (CSS 42.44 kB), `docker compose -f docker-compose.prod.yml config --quiet` exit 0, `actionlint` exit 0, `git fsck --full --no-reflogs` exit 0 (dangling objects only).
- CI: [run #18](https://github.com/AliphaticGuru/real_estate_busy-hub/actions/runs/47334934545) on commit `f29e062` (branch `ci-fix`) concluded **success**; every step including Pint, Node 22 asset build and the test suite passed.

- Follow-up (branch `ci-fix`): inventory of test classes without `RefreshDatabase` found only `AppWaitForDbCommandTest` (connection-only, no table access) plus the now-fixed `AppBuildInfoCommandTest`; added `RefreshDatabase` to the base `Tests\TestCase` and kept the existing per-class traits.

- Follow-up checks: after dropping and recreating `busy_hub_testing` empty, `php artisan test` → **318 passed (1307 assertions)** (Duration 38.06s); `php artisan test --order-by=random` → **318 passed (1307 assertions)** (Duration 37.97s); second random run → **318 passed (1307 assertions)** (Duration 39.07s); final run with final file state → **318 passed (1307 assertions)** (Duration 35.04s). All green against an empty database.

- Follow-up CI hardening: `ci.yml` actions pinned to full commit hashes with version comments — `actions/checkout@d23441a48e516b6c34aea4fa41551a30e30af803 # v6.1.0` ([release](https://github.com/actions/checkout/releases/tag/v6.1.0)), `shivammathur/setup-php@eb7c497e18156a6bbabfef1d3a82760b9eda3962 # 2.40.0` ([release](https://github.com/shivammathur/setup-php/releases/tag/2.40.0)), `actions/setup-node@8fccf151e3ba8038c300f83b40c8fd1e94f9c5ce # v7.2.0` ([release](https://github.com/actions/setup-node/releases/tag/v7.2.0)); added `concurrency: group: ci-${{ github.ref }}, cancel-in-progress: true`; added explicit job name `tests`.

- Deploy gate proof: deploy workflow looks for a successful CI check run via `gh api repos/${REPOSITORY}/commits/${SHA}/check-runs` + jq (lines 138–147 of `.github/workflows/deploy.yml`); the CI check run name is `tests` (workflow `CI`) and concluded `success` for commits `f29e062…` and `9174688…`. `actionlint` exit 0, Pint exit 0 after the latest edits.

- CI: [run #18](https://github.com/AliphaticGuru/real_estate_busy-hub/actions/runs/47334934545) on commit `f29e062` (branch `ci-fix`) concluded **success**; every step including Pint, Node 22 asset build and the test suite passed.

- CI: [run #19](https://github.com/AliphaticGuru/real_estate_busy-hub/actions/runs/47335435665) on commit `39daa11` (branch `ci-fix`) concluded **success**; every step passed.

- Handoff: CI repair is complete, green and pushed; stop. Nothing deployed and no Northflank work.

## Deploy SHA validator (branch `deploy-fix`)
- The Deploy run failed at the validator self-test because the "bad" vector `deadbeefdeadbeefdeadbeefdeadbeefdeadbeef` was a valid 40-character lowercase hex SHA; the validator was correct and the test vector was wrong; the regex was not loosened or tightened.
- Extracted `scripts/validate-sha.sh` (exit 0 for a valid SHA, exit 1 otherwise, no input echo) and made `deploy.yml` and `scripts/deploy.sh` call it, so there is one implementation.
- Added `tests/shell/validate-sha.test.sh` with accept vectors (`0123456789abcdef0123456789abcdef01234567`, `deadbeef` x5) and reject vectors (empty, 39 chars, 41 chars, uppercase hex, 40 chars with `g`, trailing newline, `$(id)`, `abc; rm -rf /`, spaces, `--help`); prints PASS/FAIL per vector, exits non-zero on failure.
- CI runs the script as step `Run deploy SHA validator tests` before the suite; the Deploy workflow self-test now calls the same script (reject list contains no valid SHA).

- CI: [run #20](https://github.com/AliphaticGuru/real_estate_busy-hub/actions/runs/47539352498) on commit `a9103a10f438441fb7b5181e46fe89b591cea6d8` (branch `deploy-fix`) concluded **success**; every step passed.

## Deploy lowercase image prefix (branch `deploy-lowercase`)
- The Deploy run failed at `docker/build-push-action` with `invalid tag "ghcr.io/AliphaticGuru/real_estate_busy-hub/app:449c...": repository name must be lowercase`; the owner/repo part of the GHCR tag was mixed-case.
- New shared script `scripts/resolve-image-prefix.sh` computes `IMAGE_PREFIX="ghcr.io/${GITHUB_REPOSITORY,,}"`, validates it against `^ghcr\.io/[a-z0-9._/-]+$` plus an empty-segment structure check, exits 1 with a clear message when invalid, and echoes the prefix.
- The Deploy workflow resolves the prefix once before any build (`Resolve Docker image prefix` step), writes it to `$GITHUB_ENV`, and uses `${{ env.IMAGE_PREFIX }}` for all three image tags (app, caddy, demo), each as `:<sha>` and `:latest`; no tag uses `github.repository` directly.
- Added the job summary step listing the three full image references with the SHA tag.
- New `tests/shell/resolve-image-prefix.test.sh` covers mixed-case lowering (`AliphaticGuru/real_estate_busy-hub` → `ghcr.io/aliphaticguru/real_estate_busy-hub`) and rejects a space and a leading slash; `ci.yml` runs it before the suite (after the deploy SHA validator tests).
- Checks: actionlint exit 0, `bash -n` exit 0 on all shell scripts, both shell tests PASS/exit 0, full suite **318 passed (1307 assertions)** on empty test DB, Pint PASS, Node 22 build OK, prod compose config exit 0, fsck exit 0, status clean after commit.

- CI: [run #47543271088](https://github.com/AliphaticGuru/real_estate_busy-hub/actions/runs/47543271088) on commit `16bd82f613e7b6e5f9983ef7e2b58ecdbc3909d7` (branch `deploy-lowercase`) concluded **success**; every step including the new prefix tests passed.

- Handoff: deploy lowercase fix complete and pushed; stop. Nothing deployed and the Deploy workflow was not run.

## Demo HTTPS and proxy headers (branch `demo-https-headers`)
- Reproduced the mixed-content bug locally behind an nginx reverse proxy that adds `X-Forwarded-Proto: https` and `X-Forwarded-For: 203.0.113.7`: raw home-page HTML had `http://127.0.0.1/build/assets/...` URLs and the temporary probe reported `scheme=http`, `secure=false`, `ip=172.21.0.4`. Caddy was replacing the ingress's forwarded headers before php-fpm saw them.
- `Caddyfile.demo` now has global `servers { trusted_proxies static private_ranges }`, so Caddy keeps trusted ingress X-Forwarded-* values (original scheme and client address) and `php_fastcgi` passes them to Laravel. This is safe only while the container is reachable solely through the host ingress and the ingress connects from a private address (documented in `README.md` and `docs/ai/NORTHFLANK.md`).
- Demo Laravel trusts only the Caddy-to-php-fpm loopback hop: `.env.demo.example` uses `TRUSTED_PROXIES=127.0.0.1` instead of `*`; `prelaunch:check --profile=demo` accepts that value, still warns for `*`, and now fails on a blank proxy list. `.env.demo.example` also sets `APP_FORCE_HTTPS=true` and `SESSION_SECURE_COOKIE=true`.
- New `APP_FORCE_HTTPS` option (default false in `.env.example`, true in demo and production examples) drives `AppServiceProvider::applyForcedHttps()`: when APP_URL starts with `https://`, `URL::forceScheme('https')` keeps `asset()`, `route()` and `@vite` output https even for a request that arrives over plain HTTP. Tests cover both forced and unforced cases.
- Added `GET /ready`: 200 with an empty body only when a trivial `SELECT 1` succeeds, otherwise 503 with an empty body. It is not in the sitemap and carries `noindex, nofollow` for the demo. Documented as the recommended Northflank readiness check; `/up` remains liveness. Tests cover success, failure, sitemap exclusion and noindex.
- Re-proof behind the same proxy in the fresh clone: home assets `https://127.0.0.1/build/assets/...`; probe `{"scheme":"https","secure":true,"ip":"203.0.113.7",...}`; guest dashboard redirect `302 -> https://127.0.0.1/login`; both Set-Cookie headers include `secure`. Temporary probe removed; `git diff` and `routes/web.php` contain no probe code.
- Checks in fresh clone: full suite **324 passed (1323 assertions)** on empty `busy_hub_testing`, random-order suite **324 passed (1323 assertions)**, Pint PASS, Node 22 build via Docker OK, prod compose config exit 0, actionlint exit 0, fsck exit 0, status clean after commits.
- CI: [run #48639025255](https://github.com/AliphaticGuru/real_estate_busy-hub/actions/runs/48639025255) on head `4f2700508544d2d10b69ea6b564112a7e62d66e1` (branch `demo-https-headers`) concluded **success**; every step passed.

- Handoff: demo HTTPS/proxy fix complete and pushed; stop. Nothing deployed and the Deploy workflow was not run.
