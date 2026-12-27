<?php

namespace Tests\Feature\Careers;

use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CareerFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_combine_search_and_filters_without_exposing_unpublished_jobs(): void
    {
        $company = User::factory()->employer()->create()->companies()->create(['name' => 'Northstar Labs']);
        $this->createJob($company, 'Laravel Developer', 'Build PHP services.', 'Berlin', 'full_time', 'remote');
        $this->createJob($company, 'Laravel Designer', 'Design interfaces.', 'Berlin', 'part_time', 'remote');
        $this->createJob($company, 'Laravel Engineer', 'Build services.', 'Paris', 'full_time', 'remote');
        $this->createJob($company, 'Laravel Analyst', 'Analyze data.', 'Berlin', 'full_time', 'hybrid');
        $this->createJob($company, 'Laravel Architect', 'Build platforms.', 'Berlin', 'full_time', 'remote', JobStatus::Draft);
        $this->createJob($company, 'Laravel Consultant', 'Build platforms.', 'Berlin', 'full_time', 'remote', JobStatus::Closed);

        $this->get(route('careers.index', [
            'q' => 'laravel',
            'location' => 'berlin',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
        ]))->assertOk()
            ->assertSee('Laravel Developer')
            ->assertDontSee('Laravel Designer')
            ->assertDontSee('Laravel Engineer')
            ->assertDontSee('Laravel Analyst')
            ->assertDontSee('Laravel Architect')
            ->assertDontSee('Laravel Consultant');
    }

    public function test_search_matches_company_and_description_case_insensitively_and_treats_wildcards_as_text(): void
    {
        $northstar = User::factory()->employer()->create()->companies()->create(['name' => 'Northstar Labs']);
        $other = User::factory()->employer()->create()->companies()->create(['name' => 'Other']);
        $this->createJob($northstar, 'Developer', 'Build PHP services.', 'Warsaw', 'full_time', 'remote');
        $this->createJob($other, 'Designer', 'Create layouts.', 'Paris', 'part_time', 'hybrid');
        $this->createJob($other, '100% Remote', 'Work anywhere.', 'Remote', 'contract', 'remote');
        $this->createJob($other, 'C_Sharp Developer', 'Build services.', 'Remote', 'contract', 'remote');

        $this->get(route('careers.index', ['q' => 'NORTHSTAR']))
            ->assertSee('Developer')->assertDontSee('Designer');
        $this->get(route('careers.index', ['q' => 'php']))
            ->assertSee('Developer')->assertDontSee('Designer');
        $this->get(route('careers.index', ['q' => '%']))
            ->assertSee('100% Remote')->assertDontSee('Developer')->assertDontSee('Designer');
        $this->get(route('careers.index', ['q' => '_']))
            ->assertSee('C_Sharp Developer')->assertDontSee('100% Remote')->assertDontSee('Designer');
    }

    public function test_changing_filters_resets_pagination_and_clearing_restores_all_jobs(): void
    {
        $company = User::factory()->employer()->create()->companies()->create(['name' => 'Acme']);

        for ($number = 1; $number <= 21; $number++) {
            $this->createJob($company, sprintf('Listing %02d', $number), 'Public listing.', 'Warsaw', 'full_time', 'remote');
        }

        Livewire::test('pages::careers.index')
            ->call('gotoPage', 2, 'page')
            ->assertSee('Listing 01')
            ->set('search', 'Listing 21')
            ->assertSee('Listing 21')
            ->assertDontSee('Listing 01')
            ->set('employment_type', 'part_time')
            ->assertSee('Try different keywords or clear your filters.')
            ->call('clearFilters')
            ->assertSet('search', '')
            ->assertSet('employment_type', '')
            ->assertSee('Listing 21')
            ->assertDontSee('Listing 01');
    }

    private function createJob(
        Company $company,
        string $title,
        string $description,
        string $location,
        string $employmentType,
        string $workplaceType,
        JobStatus $status = JobStatus::Published,
    ): void {
        $company->jobs()->create([
            'title' => $title,
            'description' => $description,
            'location' => $location,
            'employment_type' => $employmentType,
            'workplace_type' => $workplaceType,
            'status' => $status,
        ]);
    }
}
