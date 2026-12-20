<?php

namespace Tests\Feature\Careers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CareerIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_salary_uses_readable_thousands_and_keeps_legacy_fractional_values(): void
    {
        $company = User::factory()->employer()->create()->companies()->create(['name' => 'Northstar Labs']);

        $job = $company->jobs()->create([
            'title' => 'Laravel Developer',
            'description' => 'Build reliable product features.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'salary_min' => 65000,
            'salary_max' => 90000,
            'currency' => 'EUR',
            'status' => 'published',
        ]);

        $this->get('/careers')->assertOk()->assertSee('65 000 – 90 000 EUR');
        $this->get(route('careers.show', $job))->assertOk()->assertSee('65 000 – 90 000 EUR');

        $job->update(['salary_min' => 1250.25, 'salary_max' => 2000.50]);

        $this->get(route('careers.show', $job))->assertOk()->assertSee('1 250,25 – 2 000,50 EUR');
    }

    public function test_guest_can_see_only_published_jobs(): void
    {
        $employer = User::factory()->employer()->create();

        $company = $employer->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $publishedJob = $company->jobs()->create([
            'title' => 'Published PHP Developer',
            'description' => 'A published job description.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'published',
        ]);

        $draftJob = $company->jobs()->create([
            'title' => 'Draft PHP Developer',
            'description' => 'A draft job description.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'draft',
        ]);

        $closedJob = $company->jobs()->create([
            'title' => 'Closed PHP Developer',
            'description' => 'A closed job description.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'closed',
        ]);

        $this->get('/careers')
            ->assertOk()
            ->assertSee('Published PHP Developer')
            ->assertSee('Salary not specified')
            ->assertSee(route('careers.show', $publishedJob))
            ->assertDontSee('Draft PHP Developer')
            ->assertDontSee('Closed PHP Developer');

        $this->get(route('careers.show', $publishedJob))
            ->assertOk()
            ->assertSee('A published job description.')
            ->assertSee('Salary not specified');

        $this->get(route('careers.show', $draftJob))->assertNotFound();
        $this->get(route('careers.show', $closedJob))->assertNotFound();
    }
}
