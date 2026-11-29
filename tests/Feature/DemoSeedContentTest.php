<?php

namespace Tests\Feature;

use App\Enums\ListingVerificationStatus;
use App\Enums\RoleName;
use App\Models\Company;
use App\Models\Listing;
use App\Models\Professional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeedContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_refuses_without_demo_mode(): void
    {
        config(['demo.seed_allowed' => false]);

        $this->artisan('demo:seed-content')->assertExitCode(1);

        $this->assertDatabaseCount('companies', 0);
        $this->assertDatabaseCount('listings', 0);
        $this->assertDatabaseCount('professionals', 0);
    }

    public function test_command_seeds_labelled_sample_content_with_unknown_passwords(): void
    {
        config(['demo.seed_allowed' => true]);

        $this->artisan('demo:seed-content')->assertExitCode(0);

        $company = Company::where('slug', 'sample-verified-estate')->firstOrFail();
        $this->assertStringContainsString('Sample', $company->name);
        $this->assertStringContainsString('Sample', (string) $company->description);

        $verified = Listing::where('slug', 'sample-verified-villa')->firstOrFail();
        $pending = Listing::where('slug', 'sample-pending-apartment')->firstOrFail();

        $this->assertSame(ListingVerificationStatus::Verified, $verified->verification_status);
        $this->assertSame(ListingVerificationStatus::Pending, $pending->verification_status);

        foreach ([$verified, $pending] as $listing) {
            $this->assertStringContainsString('Sample', $listing->title);
            $this->assertStringContainsString('Sample', (string) $listing->description);
        }

        foreach (Professional::all() as $professional) {
            $this->assertStringContainsString('Sample', (string) $professional->bio);
            $this->assertTrue($professional->user->hasRole(RoleName::Professional));
            $this->assertStringEndsWith('.test', $professional->user->email);
            $this->assertFalse(Hash::check('password', $professional->user->password));
        }

        $this->assertCount(2, Professional::all());
    }

    public function test_command_is_idempotent(): void
    {
        config(['demo.seed_allowed' => true]);

        $this->artisan('demo:seed-content')->assertExitCode(0);
        $this->artisan('demo:seed-content')->assertExitCode(0);

        $this->assertDatabaseCount('companies', 1);
        $this->assertDatabaseCount('listings', 2);
        $this->assertDatabaseCount('professionals', 2);

        $this->assertSame(3, User::count(), 'Two sample users plus the sample company user.');
    }
}
