<?php

namespace App\Support;

class DemoMailGuard
{
    /**
     * Force the log transport on a demo unless SMTP was explicitly enabled.
     * Called from AppServiceProvider::boot() after config is loaded.
     */
    public static function apply(): void
    {
        if (self::demoActive() && ! (bool) config('demo.mail_enabled')) {
            config(['mail.default' => 'log']);
        }
    }

    public static function outboundAllowed(): bool
    {
        return ! self::demoActive() || (bool) config('demo.mail_enabled');
    }

    private static function demoActive(): bool
    {
        return (bool) config('demo.enabled');
    }
}
