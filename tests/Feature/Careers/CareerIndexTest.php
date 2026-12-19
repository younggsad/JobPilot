<?php

namespace Tests\Feature\Careers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CareerIndexTest extends TestCase
{
    use RefreshDatabase;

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
