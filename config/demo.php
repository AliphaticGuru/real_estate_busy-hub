<?php

return [

    /*
     |--------------------------------------------------------------------------
     | Demo environment
     |--------------------------------------------------------------------------
     |
     | A demo is either APP_ENV=demo or an explicit DEMO_MODE=true flag. It adds
     | a visible banner, noindex headers and robots rules, and blocks outbound
     | mail until DEMO_MAIL_ENABLED=true is set with real SMTP credentials.
     |
     */

    'enabled' => env('APP_ENV') === 'demo'
        || filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),

    'seed_allowed' => filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),

    'mail_enabled' => filter_var(env('DEMO_MAIL_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'banner' => 'Demo environment, sample data',

];
