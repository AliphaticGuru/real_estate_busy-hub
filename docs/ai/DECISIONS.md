## Inquiry-customer linking (phase progress)
- Inquiries table has `listing_id`, `professional_id`, and newly added `user_id` (nullable, indexed, nullOnDelete).
- Customers submit inquiries that are traced to their user account; `InquiryController@store` sets `user_id` only when the visitor is authenticated; guests still submit inquiries with `user_id` null.
- `InquiryPolicy`: super_admin sees all; company users see only inquiries for their own company's listings; professionals only their own (`professional_id`); customers only their own (`user_id`); `update` excludes customers.
- Migration: `php artisan make:migration add_user_id_to_inquiries_table` — `user_id`: foreignId('user_id')->nullable()->index()->nullOnDelete().
- Tests: guest inquiry works (user_id null), authenticated inquiry stores user_id, customer A cannot see customer B's inquiries (verified by `Inquiry::where('user_id', $userA->id)->get()`).
- Full suite: 126 passed (397 assertions).

## CI (phase progress)
- GitHub Actions workflow runs the test suite on ubuntu-latest against a `postgres:15-alpine` service container.
- Test suite uses the configured database when `DB_CONNECTION=pgsql` is set (CI / local Postgres); defaults to
  in-memory SQLite otherwise.

## Test database isolation
- Tests use `busy_hub_testing`, forced in `tests/TestCase.php` and `phpunit.xml`; CI uses the same name.
- Reason: tests previously ran against the dev database and wiped it.

## Public layout (checkpoint c)
- Public pages use the anonymous `<x-public-layout>` component, which includes `layouts/public.blade.php`; `@livewireStyles`/`@livewireScripts` live only in that layout so they cannot be duplicated.
- The public footer is brand/tagline only. The footer WhatsApp button was removed on request.
- Listing pages keep their own pre-filled WhatsApp link, preferring the company number and falling back to `config('services.whatsapp.number')`.
- Reason: one layout prevents divergent headers/footers, and an empty config must not render a broken `wa.me/` link.

## Mobile public navigation (checkpoint c fix)
- The public header uses Livewire's bundled Alpine (`x-data="{ open: false }"`) for the mobile menu; no extra Alpine dependency is added.
- The menu panel uses `x-show` + `x-cloak` with a global `[x-cloak] { display: none !important; }` rule to prevent a flash before Alpine starts.
- Reason: keeps JS minimal and server-rendered content intact at 360px.

## Floating/sticky public header (checkpoint c fix)
- The public header is `fixed` and visible by default; the page wrapper gets `pt-16` so content is not covered.
- A user toggle (pin button) enables auto-hide and stores the preference in `localStorage` (`public-nav-autohide`). When enabled and the page is not at the top, the header slides out after 2250ms without scrolling and returns on the next scroll.
- At the top of the page (`scrollY === 0`) the header always stays visible.
- The mobile menu panel is `absolute top-full` inside the fixed header, so opening it overlays the page instead of pushing content down.
- Requested by the user: yes — an always-visible nav with an optional auto-hide after 2000–2500ms without scrolling; it was not introduced unasked.

## Authenticated UI (stage 2)
- The brand colour lives in `resources/css/app.css` under `@theme` (`--color-brand-*`); auth/profile focus rings and primary buttons use `brand-500`/`brand-600`.
- The five placeholder components (`input`, `button`, `card`, `alert`, `page-header`) were rebuilt with explicit props instead of the undefined `$attrs`/`$variant-class`; inputs and buttons enforce a 44px minimum tap target.
- The authenticated nav and the app/guest layouts reuse the public design tokens (white surface, `border-gray-100`, `config('app.name')`, shared footer) and keep one `@livewireStyles`/`@livewireScripts` pair per layout.
- Volt PHP blocks, validation and redirects were left untouched; only markup and classes changed.
- Reason: consistent chrome across guest, auth and public pages, WCAG-sized controls, and no duplicated asset injection.

## Landing page (stage 3, stage 1)
- `layouts/public.blade.php` renders an optional `head` named slot after `<title>`; the landing page uses it for the meta description and Open Graph tags rather than adding a one-off layout.
- Featured listings are queried in the view with explicit `status = published` and `verification_status = verified` filters, eager loading `images` and `company`, ordered by `verified_at` and limited to three.
- Partner profiles are generic placeholder cards marked with the repaired `badge` component (`variant="placeholder"`); no names, testimonials or statistics are invented.
- Only the `/` route renders the landing page; no sitemap route is added in this stage.
- Reason: server-rendered SEO content with no new dependencies, and honest placeholder content until partners are onboarded.

## Caddy dev configuration fix
- `local_certs` is a Caddy global option and cannot sit inside a site block, so the site uses `tls internal` instead; that is also the line to replace with a production `tls` address.
- Caddyfile environment placeholders use `{$APP_URL:localhost}` syntax; shell-style `${APP_URL:localhost}` is not substituted and makes config adaptation fail.
- Reason: the old Caddyfile could not adapt, which left the Caddy container in a restart loop after `docker compose up`.

## Role dashboards (stage 2)
- One `/dashboard` route uses `DashboardController` and `App\Dashboard\DashboardData`; the service switches on the user's role, returns counts and recent rows, and aborts 403 when no role is assigned.
- Queries are scoped explicitly in the service: company via `listing.company_id`, professional via `professional_id`, customer via `user_id`; the Blade view contains no queries.
- A company user without a company gets zeroed counts, every list has an empty state, and only existing route names are linked; unfinished actions are disabled "Coming soon" items.
- Reason: role-aware data without relying on policies to filter result sets, and a view that cannot accidentally widen a scope.

## Slug binding for public listing routes (inquiry-flow fix)
- `listings.show`, `inquiries.create` and `inquiries.store` use explicit `{listing:slug}` route binding instead of a global `getRouteKeyName()`.
- Reason: URLs stay slug-based, inquiry pages no longer pass slugs into an `id` lookup (which caused a PostgreSQL bigint error), and `verify/checks.update` keeps its existing id binding.
- `x-button` renders an anchor when an `href` prop is supplied, so link-style actions keep the same 44px tap target as submit buttons.

## Listing detail actions (listing-buttons-readme)
- Published listing pages show "Inquire" and "WhatsApp" below the company name in one left-aligned `flex flex-wrap` row; `grow` lets the actions share a line at narrow widths or fill the row when they wrap.
- The Inquire link keeps `aria-label="Request an inspection or consultation"` so the short visible label retains the descriptive accessible name.
- Reason: both actions stay visible and tappable at 360px without adding JavaScript, while screen readers keep the full intent.

## Customer role assignment fix (inquiry-management)
- The `User` model keeps a default Customer role (`booted` creating hook) so plain factory users start as customers; other roles are assigned deliberately via `forRole()` or the registration flow.
- The register Volt component now calls `$user->assignRole(RoleName::Customer)` after creating the user, so registration assigns the customer role explicitly instead of relying on the model default.
- Factories, seeders and tests set roles deliberately via `forRole()` or explicit `assignRole()` (e.g. `User::factory()->professional()`, `UserSeeder`, `RoleTest`, `AuthenticationTest`, `RegistrationTest`).
- Reason: removes the "professional treated as customer" ambiguity by making the customer role an explicit default for new users while registration remains the explicit source of the customer role; factories and tests no longer inherit implicit defaults.

## Inquiry status management (inquiry-management)
- `InquiryController@updateStatus` returns 422 for tampered status values not in `InquiryStatus` cases, and redirects back with an error flash for disallowed/stale transitions.
- Success redirects to `inquiries.show` with a success flash; the status badge variant lives on the enum (`InquiryStatus::badgeVariant()`).
- Reason: tampered payloads fail fast with 422, stale transitions bounce back with a readable error via the shared `x-alert` component, and valid transitions flow to the show page.

## Inquiry authorization via InquiryPolicy (inquiry-management)
- `App\Http\Controllers\Controller` uses `Illuminate\Foundation\Auth\Access\AuthorizesRequests`; this Laravel version has no `Illuminate\Foundation\Http\Controllers\Controller` base, and the empty app base made `authorize()` undefined.
- `inquiries.show` and `inquiries.status.update` authorize through `InquiryPolicy` (`view` / `update`); `Inquiry::viewableBy()` and the `whereViewableBy()` scope are kept for list scoping only.
- Reason: a single authorization path (policy) for single inquiries and a single scoping path (model scope) for lists, with a test proving they agree.
- Removed `database/seeders/TownSeeder.php` (unrequested demo data) and its `DatabaseSeeder` reference; `CompanySeeder` remains.

## Inquiry email notifications (inquiry-notifications)
- `App\Notifications\InquiryReceived` is mail-only, implements `ShouldQueue`, and sets `afterCommit` in the constructor; `App\Services\InquiryNotifier` resolves the recipient and sends it on demand.
- Recipient precedence: `professional_id` set → that professional's user email; otherwise the listing company email. A missing email logs a warning and skips; the controller also catches `Throwable` so mail failures never break the submission.
- `InquiryStatus::allowedTransitions()` is the single source of truth for the status form and `updateStatus`; the show page renders one POST form (`@csrf` + `@method('PATCH')`) per valid transition. Reason: the HTML form method must be POST, and duplicating the transition map in the view would let the UI and controller drift.
- Spam protection is `throttle:5,1` on `inquiries.store` plus a hidden `website` honeypot checked before validation. Reason: cheap, stateless protection for guests without adding a CAPTCHA dependency.
- Queue uses the database driver. Both compose files add a `queue` service running `php artisan queue:work --tries=3 --max-time=3600` with `restart: unless-stopped`; prod `QUEUE_CONNECTION` is now `database` because no redis service exists. Reason: the existing migrations already create `jobs`/`failed_jobs`, so no schema change was needed.
- The queue service overrides the image healthcheck with `pgrep -f 'queue:work'`; the inherited PHP-FPM check would mark it unhealthy even while the worker ran.

## Mail and queue environment configuration
- Mail settings come only from `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME`; local development uses `MAIL_MAILER=log`, and the README documents a free-tier Brevo SMTP option without secrets.
- Reason: keeps credentials out of the repository and lets production switch transports without code changes.

## Professional consultations (professional-consultations)
- `professionals.slug` is nullable and unique; the migration backfills from `users.name` with numeric suffixes, and `Professional::creating` fills it for new rows. All public professional routes use `{professional:slug}`, so numeric ids are never exposed; null or unknown slugs return 404.
- The public directory and profile filter on `credentials_verified_at is not null`; the same guard protects the consultation form and both store actions, so unverified professionals cannot receive requests even by direct URL.
- Professional inquiries reuse the listing inquiry path: shared honeypot, shared field validation and `InquiryNotifier`, with `type` forced to `consultation`, `listing_id` null, `professional_id` from the route and `user_id` only from the authenticated user. The professional form omits the listing form's type selector.
- `InquiryReceived` shows `Professional: <name>` when `professional_id` is set and keeps the listing line otherwise. Reason: one email template with clear recipient context and no submitter contact details.
- `DemoSeeder` seeds two verified professionals of different types plus one unverified engineer, with one attached to Acme Realty, so both the visible and 404 paths are demonstrable locally.
- No `ProfessionalPolicy` was added: the pages are public, and inquiry access already goes through `InquiryPolicy` / `Inquiry::whereViewableBy()`.

## Pre-launch hardening decisions (prelaunch-app-fixes)
- `App\Models\User` implements `Illuminate\Contracts\Auth\MustVerifyEmail`, and protected routes use the `auth, verified` middleware; unverified users are redirected to the verification notice and new registrations send the verification notification through the `Registered` event.
- Reason: email verification is a launch prerequisite, and the framework middleware is the canonical enforcement point.
- Password defaults come from `AppServiceProvider` (`Password::defaults()`) with min length 10, letters, mixed case, numbers and the uncompromised check only in production.
- Reason: one policy source for registration, password update and reset, with production-only extra strength.
- Demo seeders run only in the `local` or `testing` environments, and super admin creation is available via `php artisan app:create-admin` with `--force`.
- Reason: demo data must never reach a production database.

## Email verification polling (verify-email-polling)
- The verification notice page polls every 5 seconds while visible via `wire:poll.5s.visible="checkVerified"`; the poll re-reads the authenticated user with `fresh()` and redirects only when `hasVerifiedEmail()` is true, and already-verified users are redirected on mount.
- Reason: a signed link may be opened on another device or tab, so the original page must notice verification without custom JavaScript, while the signed link remains the only thing that verifies state.
- All npm/node commands run in Docker with Node 22, and `SESSION_SECURE_COOKIE` stays in `.env.production.example` only.
- Reason: host Node is 18 (the Vite build fails there), and `.env.example` must remain usable over `http://localhost:8000`.

## Verification resend throttle (verify-resend-throttle)
- Verification email resends are limited to 3 per 10 minutes per user via Laravel's `RateLimiter` keyed as `verify-email-resend:<user id>` inside the Volt action, with a friendly remaining-seconds message when limited and no notification sent.
- Reason: an unauthenticated-style burst from one account must not be able to send unlimited mail, while other users stay unaffected; the limit resets with time.
- The resend button uses `wire:loading.attr="disabled"` and a short sent confirmation.
- Reason: prevents duplicate in-flight clicks and gives immediate feedback without custom JavaScript.

## Production infrastructure, checkpoint A (infra-prod)
- Two images from one multi-stage Dockerfile: `app` (PHP-FPM) and `caddy` (web tier). Both are tagged with the same commit SHA at deploy time.
- Reason: one build definition, and a rollback restores a matching pair of immutable images.
- The Caddy image contains the built `public/` directory instead of sharing a volume with the app container.
- Reason: no volume to go stale or to mix files between releases; static assets and PHP code always come from the same build.
- The compose network is pinned to `172.28.0.0/24` and Caddy to `172.28.0.10`; `TRUSTED_PROXIES` names only that address (not `172.16.0.0/12`, not `*`).
- Reason: it is the narrowest list that still survives container restarts, and app/queue/db publish no ports, so FPM is reachable only from that network.
- `docker/php/www.conf` leaves `listen.allowed_clients` unset.
- Reason: an empty value is an empty allow-list, and FPM dropped every connection from Caddy ("There are no allowed addresses").
- `Caddyfile` uses `php_fastcgi app:9000` with no `*.php` matcher and sets `root /var/www/html/public` inside it.
- Reason: php_fastcgi must rewrite unknown paths to `index.php`; with a `*.php` matcher, `/` and `/up` were served by `file_server` and returned 404.
- The base image installs the runtime libraries (`libzip`, `libpng`, `libjpeg-turbo`, `libwebp`, `freetype`, `icu-libs`, `libpq`) as world packages and asserts the extensions load at build time.
- Reason: `apk del .build-deps` also removed libraries that only `-dev` packages had pulled in, so the `.so` files failed to load at runtime.
- `intl` is built with `-j1`, and `opcache` is not recompiled (already part of the official image).
- Reason: the C++ intl build raced with `make -j install` ("cp: can't stat 'modules/*'"); opcache is compiled in.
- The Caddy healthcheck fetches `https://localhost/up` through Caddy to Laravel.
- Reason: a running Caddy with broken FastCGI still passes a process-level check, which is exactly the failure the rehearsal hit.
- `php_fastcgi` passes the client address to FPM as `REMOTE_ADDR`, taken from the connection Caddy accepted, not from a request header.
- Reason: `request()->ip()` is already the client address, so the normal path does not depend on `X-Forwarded-For` at all; Caddy also overwrites any client-supplied `X-Forwarded-For`, so a forged header never reaches Laravel from outside.
- `TRUSTED_PROXIES=172.28.0.10` is therefore defence in depth, not the mechanism that makes the client IP correct: a FastCGI peer that is not Caddy (measured with a throwaway proxy at `172.28.0.5`) sends `X-Forwarded-For: 203.0.113.9` and Laravel keeps the peer address as `request()->ip()`.
- A CDN or load balancer in front of Caddy changes this: Caddy would then see the CDN and pass the CDN address as `REMOTE_ADDR`, so its ranges must be added to Caddy's `trusted_proxies` **and** to `TRUSTED_PROXIES`, or every client shares one IP and one throttle bucket.

## Production hardening, checkpoint A.2
- Docker log driver for every production service: `json-file`, `max-size: 10m`, `max-file: 5`.
- Reason: container stdout is already how logs are collected (`LOG_CHANNEL=stderr`); the rotation caps disk use while keeping them greppable with `docker compose logs`.
- HSTS `max-age=604800` (one week), no `includeSubDomains`, no `preload`.
- Reason: one week is the standard safe default to recover from a bad cert/key while limiting exposure; raise it after launch stability is confirmed.
- Cache-Control `no-store` on all responses except the hashed `/build/*` assets (`public, max-age=31536000, immutable`).
- Reason: authenticated pages, forms and personalized pages are cacheable by path alone is not enough to be safe; no-store-everywhere keeps the privacy posture simple and lets a future split (no-store for authed/form, no-cache for public) happen without a second image build.

## Unified navigation (brand task, U1 task 2)
- One `<x-site-nav>` anonymous Blade component renders the fixed header used by the public, app and guest layouts; shared links for everyone (Listings, Partners, Fees, How verification works, Blog), auth-aware Dashboard (verified only) + Inquiries (allowed roles), avatar menu with logout via the new `layout.logout` Volt component mounted only inside the authenticated branch; the public auto-hide header and its `public-nav-autohide` key were removed.
- Reason: one navbar for every page, plain server-side Blade with Alpine for the mobile menu, and no Livewire payload for guests; logout reuses the existing `App\Livewire\Actions\Logout` action.

## Brand task U1 task 3 decisions (avatar, footer, new public pages)
- `<x-avatar>` computes its background colour deterministically from the user id hash (`crc32b` % 10 palette) and never stores it; accessible name falls back to the email initial when the name is empty.
- Reason: avatar colours must stay stable per user without a column, and the fallback keeps the accessible label meaningful for name-less accounts.
- Palette colours were checked with real WCAG contrast ratios (white text) and all pass ≥ 4.5:1; the avatar palette keeps white text readable.
- Reason: brand task requires ≥ 4.5:1 contrast for every avatar colour against white, measured with the WCAG relative-luminance formula in `AvatarTest`.
- The unified footer is a single `<x-site-footer>` component with `mt-auto` on a flex column min-h-screen wrapper, copyright line last; new public pages (about, mission, vision, services, contact, feedback) are draft content with a visible "Draft: pending review" notice, and `/contact` reads `CONTACT_EMAIL` plus `services.whatsapp.number` with "Contact details coming soon" when both are empty.
- Reason: Phase 1 content is still under review; drafts must not ship as final copy. The unified footer now groups info links into labelled **Support** (About, Contact, Feedback) and **Company** (Mission, Vision, Blog, Services, Partners) groups. The two groups sit side by side at every width (`flex flex-row`); the links inside each group are stacked (block) below `xl` and inline from `xl` up (`xl:flex-row xl:gap-4`).

## U1.1 review fixes (brand task)
- About/Services copy says "verified listings ... before they are featured", not "every listing ... before it goes live".
- Reason: `ListingController` only filters `status = Published` (lines 18/37) with no `verification_status` gate, so the stronger claim was not enforced. The professional-review claim stays: `ProfessionalController` (lines 20/39) and `InquiryController::ensureVerifiedProfessional` require `credentials_verified_at`.
- `App\Services\WhatsApp::link()` is the single WhatsApp link builder: strips non-digits with `preg_replace('/\D+/', '', $phone)` and `rawurlencode`s the message; contact, feedback and `InquiryController::show` all use it.
- Reason: one helper keeps number normalisation and encoding consistent; callers hide the link when the helper returns `null`.
- The avatar palette lives in `config/avatar.php`; `components/avatar.blade.php` and `AvatarTest` both read it, and the contrast test iterates it.
- Reason: one source of truth stops the component and test palettes drifting; the 50-user test replaces the flaky two-user distinctness assertion.
- Remaining indigo utilities in `resources/views` were replaced 1:1 with the green `brand-*` scale (indigo-50→brand-50 … indigo-900→brand-900), and `text-brand-70000` was corrected to `text-brand-700`.
- Reason: a single brand palette across all public, app and auth views.

## Stage U2: profile, settings and theme (branch `profile-theme`)
- The avatar colour is resolved by `App\Services\AvatarPalette::colorFor()` from `config/avatar.php`; the component and the profile preview both call it.
- Reason: one source of truth for the deterministic colour, so the preview can show the exact hex the avatar uses.
- `users.notify_inquiries` is the single opt-out flag (default true). Company inquiry emails are gated by the earliest user linked to the company (the owner); companies with no linked user keep the previous behaviour.
- Reason: the notification recipient is `companies.email`, not a user email, so a single user column needs an account owner to consult; this avoids adding a second column while still letting the company account opt out.
- Semantic tokens (surface, surface-muted, text, text-muted, border, brand) live in `@theme` with `.dark` overrides, and `@custom-variant dark (&:where(.dark, .dark *))` makes `.dark` work for utilities. Most views use tokens with no `dark:` variants; badges, alerts, form inputs and placeholder cards carry dark variants centrally.
- Reason: theming stays in one CSS/source-of-truth layer and component markup remains readable; status colours need explicit dark backgrounds to keep AA contrast.
- The theme preference is **per device** in `localStorage` under `theme` (light/dark/system, default system), applied by an inline head script in every layout before first paint; it follows the OS while in system mode and re-applies on `livewire:navigated`.
- Reason: guests need a working theme too, with no flash; syncing a preference across devices would need a `users.theme` column later.
- The inline head script is a known CSP consideration for the post-launch CSP backlog (nonce/hash needed).
- Reason: an external script would paint light mode first and cause a flash, which is the problem this script exists to prevent.
- Migration rollback tests use `RefreshDatabase` so schema changes stay inside the test transaction.
- Reason: an untransactional `migrate:fresh`/rollback cycle left migration batches uneven and broke a later slug migration test.
- The theme control is one button that cycles light → dark → system, with a white, black or half-white/black swatch; it lives only in the nav bar (all widths, beside the avatar and hamburger) and in Settings.
- Reason: the requested compact control avoids three separate buttons and keeps guest/mobile access in the top nav; footer, mobile menu and avatar dropdown duplicates were removed.
- The avatar is rendered in the nav bar at every width, next to the theme button and hamburger, instead of being hidden below `sm`.
- Reason: the mobile header must expose the account menu without opening the hamburger first.

## U2 review (branch `profile-theme`)
- Exact company-recipient rule (unchanged): `InquiryNotifier::recipientUser()` returns `listing->company->users()->orderBy('id')->first()` — the user with the lowest database id linked to the company, called the company owner. `notify()` skips only when that user's `notify_inquiries` is false; `recipientEmail()` still returns `company.email`, so the mail always goes to the company contact address. A non-owner company user's toggle has no delivery effect; with no linked user, the company email is notified as before. Tests cover owner opt-in/out, non-owner, professional, and no-user.
- Proposed smallest change (NOT applied; awaiting approval): notify each opted-in company user at their own email, and use the company contact address only when no user is linked. The professional path and the flag stay the same. Settings copy would then describe per-user delivery for companies.
- Reason: the current copy could imply any company user's toggle changes delivery, which is untrue; the copy now states the owner rule while recipients stay untouched.
- Both `localStorage.getItem` and `localStorage.setItem` in the head script are wrapped in `try/catch`; a blocked store returns `system` and never throws. The script is shared by all three layouts.
- The single three-state theme button keeps a dynamic `aria-label` (Light/Dark/System) instead of `aria-pressed`, because pressed state is binary; its initial label is derived from the stored value on every reload. Native buttons give keyboard focus, and all settings/profile/theme controls use `focus:ring-brand`.

## Demo image target (branch `demo-target`)
- One container runs Caddy (plain HTTP on `$PORT`) and PHP-FPM under `supervisord` as `www-data`; TLS stays at the host ingress.
- Reason: no FrankenPHP image was available locally, and reusing the existing PHP/Caddy/vendor/asset stages avoids revalidating extensions and keeps behaviour identical to production.
- `DB_EMULATE_PREPARES` is for pooler-style connections only; migrations use the separate direct `DB_MIGRATE_*` connection.
- Reason: transaction poolers reject native prepared statements, but DDL/migrations need a direct session.
- Demo-only `TRUSTED_PROXIES=*`, `QUEUE_CONNECTION=sync` and log mail are warnings, not failures, in `prelaunch:check --profile=demo`.
- Reason: a throwaway host may have no known proxy IP, no worker and no SMTP, while the release must still fail on missing keys or migration config.
- `app:create-admin --force` requires `ADMIN_EMAIL`, rejects the seeded `@busyhub.test` domain and generates a one-time random password.
- Reason: production/demo seeding is roles-only; no shipped account may have a known password.
- Backups reuse `backup.sh` in `BACKUP_MODE=direct` (pg_dump against the host database → gzip → GPG → retention → optional S3), scheduled daily by `routes/console.php`.
- Reason: the demo filesystem is ephemeral, so the host database needs an encrypted external backup path.
- The corrupt U1-era loose object was quarantined and restored byte-for-byte from origin; stale reflog entries were expired with `git reflog expire --stale-fix --all` only.
- Reason: repair repository integrity without rewriting reachable history or touching the working tree.

## Merge `main` into `demo-target`
- Documentation conflicts in PROGRESS.md and DECISIONS.md were resolved by keeping both sides' sections in chronological order (U2 first, demo second); no code/view/Dockerfile/workflow side was chosen.
- Reason: no decisions or checklist items from either branch may be lost, and the demo image must run the merged U2 code path with dark theme tokens.

## Northflank readiness and demo safety (branch `northflank-readiness`)
- Provider limits stay **unverified**; Sandbox-at-$20-pool behaviour is undocumented in the sources found, the card requirement is disputed between two pricing snapshots, and the claimed 4 GiB Postgres minimum conflicts with the 1 GB proposal until the dashboard is checked.
- Reason: do not present conflicting or unconfirmed provider facts as decisions; cost both disk options (`D=1` and `D=4 GiB`).
- Healthcheck start period is proposed as at least 120 s because local cold starts were 32 s (0.2 vCPU) and 82 s (0.1 vCPU).
- Reason: avoid false unhealthy/restart loops during a slow first boot; the real Sandbox deploy window is still unverified.
- `APP_ENV=demo` or `DEMO_MODE=true` activates a visible banner, `X-Robots-Tag`, full robots disallow, and a forced `log` mail transport unless `DEMO_MAIL_ENABLED=true`.
- Reason: a public sample app must never be indexed or send real mail by accident.
- `demo:seed-content` is gated on `DEMO_MODE=true`, labels every sample record “Sample”, and gives sample users random unknown passwords so demo logins come only from `app:create-admin`.
- Reason: sample data must be obviously fake and must not create shared known credentials.
- SMTP timeout defaults to 10 s; Resend SMTP values come from its published docs and any other provider uses its own documented `MAIL_*` values.
- Reason: `QUEUE_CONNECTION=sync` sends mail inline, so an unreachable SMTP host must not hang inquiry submission.

## Release logging and build identity (branch `release-logging`)
- Release steps are timestamped start/done pairs so a slow cold start can be attributed to config, DB, migrate or cache.
- Reason: the measured first boot can take tens of seconds; silent waits look like a hang.
- DB readiness uses the direct migration connection with bounded retries (30 × 2 s); failures log host, port, database and username but never the password, then fail with an explicit host:port message.
- Reason: a bad DB password or unreachable host should be diagnosable without leaking credentials or hanging forever.
- Build identity is baked into `.build-info` outside the web root and exposed only via `app:build-info` and release logs.
- Reason: operators need provenance without publishing it to visitors or `/up`.

## CI repair (branch `ci-fix`)
- `AppBuildInfoCommandTest` now uses `RefreshDatabase` because it renders `/`, which queries `listings`; CI starts with an empty test database.
- Reason: the test passed locally only because the dev database already had tables, so it depended on local state rather than its own setup.
- `ci.yml` runs on every push and pull request with `permissions: contents: read`, full-version action pins, PHP 8.5 with the listed extensions, a Node 22 asset build, a Pint check and explicit app/DB/`DB_MIGRATE_*` environment variables; all original steps are kept.
- Reason: the old workflow ran only on `main`, used Node 20, had no style check and left database/migration settings implicit.
- The Postgres service is named `postgres`, published on `127.0.0.1:5432`, and the test database is `busy_hub_testing` in CI, `phpunit.xml` and `TestCase.php`.
- Reason: job-level services are reached through published ports on the runner, and tests must never touch the dev database.

## CI follow-up (branch `ci-fix`)
- The base `Tests\TestCase` uses `RefreshDatabase`; the per-class traits already present are kept.
- Reason: no future test class can forget transactional isolation and must not depend on leftover schema.
- The CI actions are pinned to full commit hashes with version comments, and the workflow has a `ci-<ref>` concurrency group with in-progress cancellation.
- Reason: reproducible CI pins and cancellation of superseded runs for the same ref.

## Agent guard (branch `ci-fix`)
- Before reporting done, the suite is run against an empty testing database; tests must not depend on tables left by earlier runs.
- Reason: a green suite on a dirty database hides schema-dependent tests.

## Deploy SHA validator (branch `deploy-fix`)
- The SHA validator lives in `scripts/validate-sha.sh`; the Deploy workflow self-test and the server-side deploy call it, so there is one implementation.
- Reason: the failed Deploy self-test proved duplicated inline validators can drift; one script keeps workflow and server behaviour in sync.
- The self-test vectors treat `deadbeefdeadbeefdeadbeefdeadbeefdeadbeef` as valid (40 lowercase hex chars) and cover the reject cases; the validator regex was not changed.
- Reason: the validator was correct and the test vector was wrong, so only the vectors needed correction.

## Deploy image prefix (branch `deploy-lowercase`)
- The GHCR image prefix is computed once as `ghcr.io/${GITHUB_REPOSITORY,,}`, validated against `^ghcr\.io/[a-z0-9._/-]+$` plus an empty-segment structure check, and written to `$GITHUB_ENV`; all three image tags (app, caddy, demo, each `:<sha>` and `:latest`) use it, never `github.repository` directly.
- Reason: GHCR rejects mixed-case repository names with `invalid tag ... repository name must be lowercase`; one resolved, validated prefix keeps workflow tags and the job summary in sync.

## Deploy image prefix tests (branch `deploy-lowercase`)
- `tests/shell/resolve-image-prefix.test.sh` covers mixed-case lowering and rejects invalid repositories (spaces, leading slash).
- Reason: the lowercase fix is only safe if the resolve/validate logic and its vectors stay covered in CI before the suite.

## Demo HTTPS and proxy headers (branch `demo-https-headers`)
- The demo container uses `TRUSTED_PROXIES=127.0.0.1`: with Caddy and php-fpm in one container, the only hop Laravel must trust is Caddy's loopback connection to php-fpm, not a Docker range or `*`.
- Reason: trusting `*` lets any client spoof X-Forwarded-For and poison per-client throttle buckets; trusting loopback is the narrowest list that matches the demo topology.
- `Caddyfile.demo` uses `servers { trusted_proxies static private_ranges }` so Caddy keeps the host ingress's original X-Forwarded-Proto/For instead of replacing them before php-fpm.
- Reason: the host ingress terminates TLS and forwards plain HTTP; replacing the headers made Laravel see `http` and generated mixed-content asset URLs. Assume the ingress connects from a private address and that the container is reachable solely through it; if that assumption fails, use the exact ingress CIDR in both Caddy's trusted_proxies and `TRUSTED_PROXIES`.
- `APP_FORCE_HTTPS=true` forces `https` generated URLs when APP_URL is `https`, as defence in depth behind a TLS-terminating ingress; false locally so `http://localhost` works.
- Reason: a request that arrives over the container's plain HTTP port must not emit `http://` asset links on an https page.
- `/ready` is the recommended Northflank readiness check (DB query, empty 200/503 body); `/up` stays liveness.
- Reason: liveness confirms the process is up, readiness confirms the database path works; neither leaks details or gets indexed.
