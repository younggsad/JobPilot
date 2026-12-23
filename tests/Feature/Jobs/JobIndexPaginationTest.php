<?php

namespace Tests\Feature\Jobs;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobIndexPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_jobs_page_displays_only_twenty_jobs_per_page(): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        for ($i = 1; $i <= 21; $i++) {
            $job = $company->jobs()->create([
                'title' => "Job Listing {$i}",
                'description' => 'Job description.',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
                'status' => 'draft',
            ]);

            $job->forceFill([
                'created_at' => now()->subMinutes($i),
            ])->saveQuietly();
        }

        $this->actingAs($user)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('Job Listing 1')
            ->assertSee('Job Listing 20')
            ->assertDontSee('Job Listing 21');
    }

    public function test_user_can_view_second_page_of_jobs(): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        for ($i = 1; $i <= 21; $i++) {
            $job = $company->jobs()->create([
                'title' => "Job Listing {$i}",
                'description' => 'Job description.',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
                'status' => 'draft',
            ]);

            $job->forceFill([
                'created_at' => now()->subMinutes($i),
            ])->saveQuietly();
        }

        $this->actingAs($user)
            ->get(route('jobs.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Job Listing 21')
            ->assertDontSee('Job Listing 1');
    }

    public function test_user_cannot_see_other_users_jobs_on_paginated_pages(): void
    {
        $user = User::factory()->employer()->create();
        $anotherUser = User::factory()->create();

        $company = $user->companies()->create([
            'name' => 'My Company',
        ]);

        $anotherCompany = $anotherUser->companies()->create([
            'name' => 'Private Company',
        ]);

        for ($i = 1; $i <= 21; $i++) {
            $job = $company->jobs()->create([
                'title' => "My Job {$i}",
                'description' => 'My job description.',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
                'status' => 'draft',
            ]);

            $job->forceFill([
                'created_at' => now()->subMinutes($i),
            ])->saveQuietly();
        }

        $anotherCompany->jobs()->create([
            'title' => 'Private Job',
            'description' => 'Private job description.',
            'employment_type' => 'contract',
            'workplace_type' => 'hybrid',
            'status' => 'draft',
        ]);

        $this->actingAs($user)
            ->get(route('jobs.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('My Job 21')
            ->assertDontSee('Private Job')
            ->assertDontSee('Private Company');
    }
}
