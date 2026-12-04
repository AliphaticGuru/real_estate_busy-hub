<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppBuildInfoCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_prints_the_baked_build_identity(): void
    {
        $path = base_path('.build-info');
        $original = is_file($path) ? file_get_contents($path) : null;

        file_put_contents($path, "GIT_SHA=abcdef1234567890\nBUILD_TIME=2026-11-30T12:00:00Z\n");

        try {
            $this->artisan('app:build-info')
                ->expectsOutput('build abcdef1 built 2026-11-30T12:00:00Z')
                ->assertExitCode(0);
        } finally {
            $this->restoreBuildInfo($path, $original);
        }
    }

    public function test_build_identity_is_not_exposed_on_pages_or_headers(): void
    {
        $path = base_path('.build-info');
        $original = is_file($path) ? file_get_contents($path) : null;

        file_put_contents($path, "GIT_SHA=deadbeefcafe1234\nBUILD_TIME=2026-11-30T12:00:00Z\n");

        try {
            foreach (['/', '/up', route('robots.txt')] as $url) {
                $response = $this->get($url)->assertOk();

                $response->assertDontSee('deadbeefcafe1234');
                $response->assertDontSee('2026-11-30T12:00:00Z');
                $this->assertStringNotContainsString('deadbeefcafe1234', $response->headers->__toString());
            }
        } finally {
            $this->restoreBuildInfo($path, $original);
        }
    }

    private function restoreBuildInfo(string $path, string|false|null $original): void
    {
        if ($original === null || $original === false) {
            if (is_file($path)) {
                unlink($path);
            }

            return;
        }

        file_put_contents($path, $original);
    }
}
