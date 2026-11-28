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
}
