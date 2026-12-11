<?php

namespace Database\Seeders;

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
    }
}
