<?php

namespace Tests\Feature\Jobs;

use App\Models\User;
use App\Queries\EmployerJobsQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobIndexPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_equal_timestamps_have_stable_pages_and_companies_are_eager_loaded(): void
    {
        $this->freezeTime();
        $owner = User::factory()->employer()->create();
        $jobs = $owner->companies()->create(['name' => 'Acme'])->jobs();
        $ids = [];
        foreach (range(1, 21) as $i) {
            $ids[] = $jobs->create([
                'title' => "Listing {$i}",
                'description' => 'Build software.',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
            ])->id;
        }

        $this->actingAs($owner)->get(route('jobs.index'))
            ->assertOk()->assertViewHas('jobs', fn ($page) => $page->pluck('id')->all() === array_slice(array_reverse($ids), 0, 20));
        $this->get(route('jobs.index', ['page' => 2]))
            ->assertOk()->assertViewHas('jobs', fn ($page) => $page->pluck('id')->all() === [$ids[0]]);
    }

    public function test_listing_companies_do_not_require_per_job_queries(): void
    {
        $owner = User::factory()->employer()->create();
        foreach (['Acme', 'Orbit'] as $name) {
            $owner->companies()->create(['name' => $name])->jobs()->create([
                'title' => 'Developer',
                'description' => 'Build software.',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
            ]);
        }

        $this->expectsDatabaseQueryCount(3);
        $first = app(EmployerJobsQuery::class)->paginate($owner);
        $this->assertEqualsCanonicalizing(['Acme', 'Orbit'], $first->pluck('company.name')->all());
    }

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
