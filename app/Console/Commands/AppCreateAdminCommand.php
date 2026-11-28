<?php

namespace App\Console\Commands;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AppCreateAdminCommand extends Command
{
    /**
     * The signature of the console command.
     */
    protected $signature = 'app:create-admin {--force : Create the admin without interactive prompts}';

    /**
     * The console command description.
     */
    protected $description = 'Create a super admin user for the application';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! $this->option('force') && ! $this->input->isInteractive()) {
            $this->error('This command must be run interactively or with --force.');

            return self::FAILURE;
        }

        $name = $this->option('force')
            ? 'Platform Admin'
            : $this->prompt('Administrator name');

        $email = $this->option('force')
            ? (string) config('app.admin_email')
            : (string) $this->prompt('Administrator email');

        if ($email === '' || str_contains($email, '@busyhub.test')) {
            $this->error('ADMIN_EMAIL must be set and must not use the seeded @busyhub.test domain.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('A user with that email already exists.');

            return self::FAILURE;
        }

        $plainPassword = $this->option('force')
            ? (string) env('ADMIN_PASSWORD')
            : ($this->confirm('Generate a strong password?') ? '' : (string) $this->secret('Administrator password'));

        $generated = $plainPassword === '';

        if ($generated) {
            $plainPassword = Str::random(24);
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($plainPassword),
            'email_verified_at' => now(),
        ]);

        $user->assignRole(RoleName::SuperAdmin);

        if ($generated) {
            $this->warn('Generated admin password (shown once): '.$plainPassword);
        }

        $this->info('Super admin created successfully.');

        return self::SUCCESS;
    }
}
