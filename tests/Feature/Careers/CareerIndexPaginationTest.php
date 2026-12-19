<?php

namespace Tests\Feature\Careers;

use App\Enums\JobStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CareerIndexPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_only_published_jobs_across_two_pages(): void
    {
        $employer = User::factory()->employer()->create();
        $firstCompany = $employer->companies()->create(['name' => 'First Company']);
        $secondCompany = $employer->companies()->create(['name' => 'Second Company']);

        for ($number = 1; $number <= 21; $number++) {
            $company = $number % 2 === 0 ? $firstCompany : $secondCompany;

            $job = $company->jobs()->create([
                'title' => sprintf('Published listing %02d', $number),
                'description' => 'Public job description.',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
                'status' => JobStatus::Published,
            ]);

            $job->forceFill(['created_at' => '2026-01-01 12:00:00'])->saveQuietly();
        }

        foreach ([JobStatus::Draft, JobStatus::Closed] as $status) {
            $firstCompany->jobs()->create([
                'title' => "Hidden {$status->value} listing",
                'description' => 'Private job description.',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
                'status' => $status,
            ]);
        }

        $firstPage = $this->get(route('careers.index'))
            ->assertOk()
            ->assertSee('Published listing 21')
            ->assertSee('Published listing 02')
            ->assertDontSee('Published listing 01')
            ->assertDontSee('Hidden draft listing')
            ->assertDontSee('Hidden closed listing')
            ->assertSee('aria-label="Go to page 2"', false);

        $secondPage = $this->get(route('careers.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Published listing 01')
            ->assertDontSee('Published listing 02')
            ->assertDontSee('Hidden draft listing')
            ->assertDontSee('Hidden closed listing');

        $this->assertSame(20, substr_count($firstPage->getContent(), 'View details'));
        $this->assertSame(1, substr_count($secondPage->getContent(), 'View details'));

        Livewire::test('pages::careers.index')
            ->call('gotoPage', 2, 'page')
            ->assertSee('Published listing 01')
            ->assertDontSee('Published listing 02');
    }
}
