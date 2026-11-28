<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppCreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_command_refuses_to_run_non_interactively_without_force(): void
    {
        $this->artisan('app:create-admin', ['--no-interaction' => true])
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_force_requires_an_admin_email(): void
    {
        config(['app.admin_email' => null]);

        $this->artisan('app:create-admin', ['--force' => true])->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_force_refuses_the_seeded_demo_domain(): void
    {
        config(['app.admin_email' => 'admin@busyhub.test']);

        $this->artisan('app:create-admin', ['--force' => true])->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['email' => 'admin@busyhub.test']);
    }

    public function test_force_creates_a_super_admin_with_a_generated_password(): void
    {
        config(['app.admin_email' => 'owner@example.com']);
        putenv('ADMIN_PASSWORD');

        $this->artisan('app:create-admin', ['--force' => true])
            ->expectsOutputToContain('Generated admin password')
            ->assertExitCode(0);

        $user = User::where('email', 'owner@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole(RoleName::SuperAdmin));
    }
}
