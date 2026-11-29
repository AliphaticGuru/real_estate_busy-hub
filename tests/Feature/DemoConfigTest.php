<?php

namespace Tests\Feature;

use PDO;
use Tests\TestCase;

class DemoConfigTest extends TestCase
{
    public function test_pooler_and_migration_connections_are_configured(): void
    {
        $this->assertArrayHasKey('migrate', config('database.connections'));
        $this->assertSame('pgsql', config('database.connections.migrate.driver'));

        $options = config('database.connections.pgsql.options');

        $this->assertIsArray($options);
        $this->assertArrayHasKey(PDO::ATTR_EMULATE_PREPARES, $options);
        $this->assertFalse($options[PDO::ATTR_EMULATE_PREPARES]);
    }

    public function test_cron_commands_and_encrypted_backup_are_documented_in_code(): void
    {
        $console = (string) file_get_contents(base_path('routes/console.php'));
        $backup = (string) file_get_contents(base_path('backup.sh'));

        $this->assertStringContainsString('queue:work --stop-when-empty --max-time=50', $console);
        $this->assertStringContainsString('schedule:run', $console);
        $this->assertStringContainsString('/usr/local/bin/backup.sh', $console);
        $this->assertStringContainsString('BACKUP_MODE="${BACKUP_MODE:-compose}"', $backup);
        $this->assertStringContainsString('pg_dump', $backup);
        $this->assertStringContainsString('gpg', $backup);
    }
}
