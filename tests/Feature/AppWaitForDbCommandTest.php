<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AppWaitForDbCommandTest extends TestCase
{
    public function test_unreachable_database_exits_with_clear_message_and_no_password(): void
    {
        config(['database.connections.migrate' => [
            'driver' => 'pgsql',
            'host' => '127.0.0.1',
            'port' => '1',
            'database' => 'secret_database',
            'username' => 'secret_username',
            'password' => 'SuperSecretPassword123',
            'charset' => 'utf8',
            'prefix' => '',
            'sslmode' => 'disable',
        ]]);

        $exitCode = Artisan::call('app:wait-for-db', ['--attempts' => 1, '--sleep' => 0]);

        $this->assertSame(1, $exitCode);

        $output = Artisan::output();

        $this->assertStringContainsString('database not reachable at 127.0.0.1:1', $output);
        $this->assertStringContainsString('db wait 1/1', $output);
        $this->assertStringContainsString('host=127.0.0.1', $output);
        $this->assertStringContainsString('port=1', $output);
        $this->assertStringContainsString('database=secret_database', $output);
        $this->assertStringContainsString('username=secret_username', $output);
        $this->assertStringNotContainsString('SuperSecretPassword123', $output);
    }

    public function test_reachable_database_succeeds(): void
    {
        config(['database.connections.migrate' => config('database.connections.'.config('database.default'))]);

        $exitCode = Artisan::call('app:wait-for-db', ['--attempts' => 1, '--sleep' => 0]);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('database reachable at', Artisan::output());
    }

    public function test_reachable_database_with_wrong_password_never_logs_it(): void
    {
        $config = config('database.connections.'.config('database.default'));
        $config['password'] = 'WrongPass123';
        config(['database.connections.migrate' => $config]);

        $exitCode = Artisan::call('app:wait-for-db', ['--attempts' => 1, '--sleep' => 0]);

        $this->assertSame(1, $exitCode);
        $this->assertStringNotContainsString('WrongPass123', Artisan::output());
    }

    public function test_db_url_password_is_never_logged(): void
    {
        $config = config('database.connections.migrate');
        $config['url'] = 'pgsql://busyhub:UrlPass123@nonexistent.invalid:5432/busy_hub';
        config(['database.connections.migrate' => $config]);

        $exitCode = Artisan::call('app:wait-for-db', ['--attempts' => 1, '--sleep' => 0]);

        $this->assertSame(1, $exitCode);
        $this->assertStringNotContainsString('UrlPass123', Artisan::output());
        $this->assertStringNotContainsString('://busyhub:UrlPass123@', Artisan::output());
    }

    public function test_special_character_password_is_never_logged(): void
    {
        $config = config('database.connections.'.config('database.default'));
        $config['password'] = 'P@ss:word/with%chars';
        config(['database.connections.migrate' => $config]);

        $exitCode = Artisan::call('app:wait-for-db', ['--attempts' => 1, '--sleep' => 0]);

        $this->assertSame(1, $exitCode);
        $this->assertStringNotContainsString('P@ss:word/with%chars', Artisan::output());
    }

    public function test_release_script_logs_before_and_after_every_step(): void
    {
        $script = (string) file_get_contents(base_path('docker/demo/release.sh'));

        foreach ([
            'config check: start',
            'config check: done',
            'database connectivity: start',
            'database connectivity: done',
            'migrate: start',
            'migrate: done',
            'cache: start',
            'cache: done',
            'process start: start',
            'process start: done',
        ] as $line) {
            $this->assertStringContainsString($line, $script);
        }
    }
}
