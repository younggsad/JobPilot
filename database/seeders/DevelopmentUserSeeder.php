<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DevelopmentUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException(
                'DevelopmentUserSeeder can only run in the local environment.'
            );
        }

        $user = User::query()->firstOrNew([
            'email' => 'developer@jobpilot.test',
        ]);

        $user->forceFill([
            'name' => 'Local Developer',
            'password' => 'password',
            'email_verified_at' => now(),
        ])->save();

        $employer = User::query()->firstOrNew([
            'email' => 'employer@jobpilot.test',
        ]);

        $employer->forceFill([
            'name' => 'Local Employer',
            'password' => 'password',
            'email_verified_at' => now(),
            'role' => UserRole::Employer,
        ])->save();

        $admin = User::query()->firstOrNew([
            'email' => 'admin@jobpilot.test',
        ]);

        $admin->forceFill([
            'name' => 'Local Admin',
            'password' => 'password',
            'email_verified_at' => now(),
            'role' => UserRole::Admin,
        ])->save();
    }
}
