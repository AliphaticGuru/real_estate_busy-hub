<?php

namespace App\Console\Commands;

use App\Enums\ListingStatus;
use App\Enums\ListingVerificationStatus;
use App\Enums\ProfessionalType;
use App\Enums\RoleName;
use App\Models\Company;
use App\Models\Listing;
use App\Models\Professional;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoSeedContentCommand extends Command
{
    protected $signature = 'demo:seed-content';

    protected $description = 'Seed clearly labelled sample content into a demo environment';

    public function handle(): int
    {
        if (! (bool) config('demo.seed_allowed')) {
            $this->error('demo:seed-content requires DEMO_MODE=true. No data was created.');

            return self::FAILURE;
        }

        $companyUser = $this->sampleUser('Sample Company Manager', 'sample-company@sample.test', RoleName::Company);
        $company = Company::firstOrCreate(
            ['slug' => 'sample-verified-estate'],
            [
                'name' => 'Sample Verified Estate',
                'description' => 'Sample company used to demonstrate verified listings.',
                'email' => 'sample-company@sample.test',
                'status' => 'active',
            ],
        );

        $companyUser->forceFill(['company_id' => $company->id])->save();

        Listing::firstOrCreate(
            ['slug' => 'sample-verified-villa'],
            [
                'company_id' => $company->id,
                'created_by' => $companyUser->id,
                'title' => 'Sample Verified Villa in Abuja',
                'description' => 'Sample listing with a completed verification checklist.',
                'property_type' => 'villa',
                'price' => 45000000,
                'city' => 'Abuja',
                'district' => 'Gwarinpa',
                'status' => ListingStatus::Published,
                'verification_status' => ListingVerificationStatus::Verified,
            ],
        );

        Listing::firstOrCreate(
            ['slug' => 'sample-pending-apartment'],
            [
                'company_id' => $company->id,
                'created_by' => $companyUser->id,
                'title' => 'Sample Pending Apartment in Abuja',
                'description' => 'Sample listing still waiting for a verifier.',
                'property_type' => 'apartment',
                'price' => 12000000,
                'city' => 'Abuja',
                'district' => 'Wuse',
                'status' => ListingStatus::Draft,
                'verification_status' => ListingVerificationStatus::Pending,
            ],
        );

        $lawyer = $this->sampleUser('Sample Property Lawyer', 'sample-lawyer@sample.test', RoleName::Professional);
        $engineer = $this->sampleUser('Sample Site Engineer', 'sample-engineer@sample.test', RoleName::Professional);

        Professional::firstOrCreate(
            ['user_id' => $lawyer->id],
            [
                'company_id' => $company->id,
                'type' => ProfessionalType::Lawyer,
                'registration_body' => 'Sample Bar Association',
                'registration_number' => 'SAMPLE-LAW-001',
                'bio' => 'Sample lawyer profile for the demo directory.',
                'credentials_verified_at' => now(),
            ],
        );

        Professional::firstOrCreate(
            ['user_id' => $engineer->id],
            [
                'company_id' => $company->id,
                'type' => ProfessionalType::Engineer,
                'registration_body' => 'Sample Engineering Board',
                'registration_number' => 'SAMPLE-ENG-002',
                'bio' => 'Sample engineer profile awaiting credential review.',
                'credentials_verified_at' => null,
            ],
        );

        $this->info('Sample demo content created. Logins come only from app:create-admin; sample users have unknown random passwords.');

        return self::SUCCESS;
    }

    /**
     * Create a sample account with a password nobody knows.
     */
    private function sampleUser(string $name, string $email, RoleName $role): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make(Str::random(32)),
                'email_verified_at' => now(),
            ],
        );

        $user->assignRole($role);

        return $user;
    }
}
