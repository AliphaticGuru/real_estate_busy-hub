<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class PreLaunchCheckCommand extends Command
{
    /**
     * The signature of the console command.
     */
    protected $signature = 'prelaunch:check {--profile=production : production or demo}';

    /**
     * The console command description.
     */
    protected $description = 'Run pre-launch configuration checks';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $profile = (string) $this->option('profile');

        if (! in_array($profile, ['production', 'demo'], true)) {
            $this->error('Unknown prelaunch profile: '.$profile.'. Use production or demo.');

            return self::FAILURE;
        }

        if (! $this->laravel->environment('production') && $profile !== 'demo') {
            return self::SUCCESS;
        }

        $failures = $this->failures($profile);
        $warnings = $this->warnings($profile);

        foreach ($warnings as $warning) {
            $this->warn('Demo profile warning: '.$warning);
        }

        if ($failures === []) {
            $this->info('Pre-launch checks passed'.($profile === 'demo' ? ' (demo profile).' : '.'));

            return self::SUCCESS;
        }

        foreach ($failures as $failure) {
            $this->error($failure);
        }

        $this->error('Pre-launch checks failed. Fix the issues above before launch.');

        return self::FAILURE;
    }

    /**
     * Configuration issues that block a launch.
     *
     * @return array<int, string>
     */
    private function failures(string $profile): array
    {
        $failures = [];

        if ((bool) config('app.debug')) {
            $failures[] = 'APP_DEBUG must be false.';
        }

        if (blank(config('app.key'))) {
            $failures[] = 'APP_KEY must be set.';
        }

        if ((string) config('app.name') === 'Laravel') {
            $failures[] = 'APP_NAME must not be the default "Laravel".';
        }

        if ($profile === 'production') {
            if (str_contains((string) config('app.url'), 'localhost') || str_starts_with((string) config('app.url'), 'http://')) {
                $failures[] = 'APP_URL must be a public https URL.';
            }

            if (in_array((string) config('mail.default'), ['log', 'array'], true)) {
                $failures[] = 'MAIL_MAILER must not be "log" or "array" in production (use smtp or resend).';
            }

            $trustedProxies = config('app.trusted_proxies');

            if ($trustedProxies === '*' || blank($trustedProxies)) {
                $failures[] = 'TRUSTED_PROXIES must be a comma-separated list of proxy IPs/CIDRs, not "*" or empty.';
            }

            if (! (bool) config('session.secure')) {
                $failures[] = 'SESSION_SECURE_COOKIE must be true in production.';
            }
        } else {
            foreach (['host', 'database', 'username'] as $key) {
                if (blank(config("database.connections.migrate.{$key}"))) {
                    $failures[] = 'DB_MIGRATE_'.strtoupper($key).' must be set for the demo migration connection.';
                }
            }

            if (blank((string) config('app.trusted_proxies'))) {
                $failures[] = 'TRUSTED_PROXIES must be set for the demo profile (the Caddy-to-php-fpm hop, e.g. 127.0.0.1).';
            }
        }

        if (
            in_array((string) config('session.driver'), ['redis'], true)
            || (string) config('cache.default') === 'redis'
        ) {
            if (blank(config('cache.stores.default.host'))) {
                $failures[] = 'Redis requires REDIS_HOST to be configured.';
            }
        }

        return $failures;
    }

    /**
     * Demo-only advisories that do not block the rehearsal image.
     *
     * @return array<int, string>
     */
    private function warnings(string $profile): array
    {
        if ($profile !== 'demo') {
            return [];
        }

        $warnings = [];

        if ((string) config('app.trusted_proxies') === '*') {
            $warnings[] = 'TRUSTED_PROXIES="*" trusts every proxy; use a comma-separated proxy list on the real host.';
        }

        if ((string) config('queue.default') === 'sync') {
            $warnings[] = 'QUEUE_CONNECTION=sync delivers mail inline and needs no worker; use "database" with a worker for real traffic.';
        }

        if (in_array((string) config('mail.default'), ['log', 'array'], true)) {
            $warnings[] = 'MAIL_MAILER is not SMTP; set SMTP credentials on the real host so verification mail is delivered.';
        }

        if (str_contains((string) config('app.url'), 'localhost') || str_starts_with((string) config('app.url'), 'http://')) {
            $warnings[] = 'APP_URL is not a public https URL; the host ingress should terminate TLS and provide a custom domain.';
        }

        if (! (bool) config('session.secure')) {
            $warnings[] = 'SESSION_SECURE_COOKIE is false; set it to true behind a TLS ingress.';
        }

        if ((bool) env('DB_EMULATE_PREPARES', false)) {
            $warnings[] = 'DB_EMULATE_PREPARES is enabled for pooler compatibility; use a direct DB_MIGRATE_* connection for migrations.';
        }

        return $warnings;
    }
}
