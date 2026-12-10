<?php

namespace Tests\Feature;

use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ReadinessHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_ready_returns_200_when_the_database_query_succeeds(): void
    {
        $this->get('/ready')->assertOk();
    }

    public function test_ready_returns_503_when_the_database_query_fails(): void
    {
        $manager = Mockery::mock(DatabaseManager::class);
        $manager->shouldReceive('getConnections')->andReturn([]);
        $manager->shouldReceive('select')->andThrow(new RuntimeException('database unavailable'));
        $this->app->instance('db', $manager);

        $this->get('/ready')->assertStatus(503);
    }

    public function test_ready_is_not_listed_in_the_sitemap(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $this->assertStringNotContainsString('/ready', $response->getContent());
    }

    public function test_ready_has_noindex_for_the_demo(): void
    {
        config(['demo.enabled' => true]);

        $this->get('/ready')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
