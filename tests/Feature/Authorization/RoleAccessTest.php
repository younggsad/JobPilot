<?php

namespace Tests\Feature\Authorization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_cannot_access_company_management_pages(): void
    {
        $employee = User::factory()->employee()->create();

        $company = User::factory()
            ->employer()
            ->create()
            ->companies()
            ->create(['name' => 'Acme Corporation']);

        $routes = [
            route('companies.index'),
            route('companies.create'),
            route('companies.show', $company),
            route('companies.edit', $company),
        ];

        foreach ($routes as $url) {
            $this->actingAs($employee)
                ->get($url)
                ->assertForbidden();
        }
    }

    public function test_employee_cannot_access_job_management_pages(): void
    {
        $employee = User::factory()->employee()->create();

        $employer = User::factory()->employer()->create();

        $company = $employer->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop backend applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'draft',
        ]);

        $routes = [
            route('jobs.index'),
            route('jobs.create'),
            route('jobs.show', $job),
            route('jobs.edit', $job),
        ];

        foreach ($routes as $url) {
            $this->actingAs($employee)
                ->get($url)
                ->assertForbidden();
        }
    }

    public function test_employer_can_access_management_pages(): void
    {
        $employer = User::factory()->employer()->create();

        $company = $employer->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop backend applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'draft',
        ]);

        $routes = [
            route('companies.index'),
            route('companies.create'),
            route('companies.show', $company),
            route('companies.edit', $company),
            route('jobs.index'),
            route('jobs.create'),
            route('jobs.show', $job),
            route('jobs.edit', $job),
        ];

        foreach ($routes as $url) {
            $this->actingAs($employer)
                ->get($url)
                ->assertOk();
        }
    }

    public function test_guest_cannot_access_management_pages(): void
    {
        $this->get(route('companies.index'))
            ->assertRedirect(route('login'));

        $this->get(route('jobs.index'))
            ->assertRedirect(route('login'));
    }
}
