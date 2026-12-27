<?php

namespace Tests\Feature\Jobs;

use App\Dto\Job\JobFiltersDto;
use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use App\Repositories\Interfaces\JobRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobRepositoryPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_matching_company_does_not_bypass_publication_or_availability_checks(): void
    {
        $owner = User::factory()->employer()->create();
        $company = $owner->companies()->create(['name' => 'Acme Labs']);
        $visible = $this->createJob($company);
        $this->createJob($company, ['status' => JobStatus::Draft]);
        $this->createJob($company, ['status' => JobStatus::Closed]);

        $blocked = $owner->companies()->create(['name' => 'Acme Studio']);
        $this->createJob($blocked);
        $blocked->forceFill(['blocked_at' => now()])->save();

        $other = User::factory()->employer()->create();
        $this->createJob($other->companies()->create(['name' => 'Acme Group']));
        $other->forceFill(['blocked_at' => now()])->save();

        $page = $this->app->make(JobRepositoryInterface::class)
            ->paginatePublished(JobFiltersDto::fromInput('ACME', '', '', ''));

        $this->assertSame([$visible->id], array_column($page->items(), 'id'));
    }

    public function test_search_matches_title_or_description_and_requires_all_other_filters(): void
    {
        $company = User::factory()->employer()->create()->companies()->create(['name' => 'Acme']);
        $title = $this->createJob($company, ['title' => 'PHP Developer']);
        $description = $this->createJob($company, ['description' => 'Build PHP APIs']);
        $this->createJob($company);
        $this->createJob($company, ['title' => 'PHP', 'location' => 'Berlin']);
        $this->createJob($company, ['title' => 'PHP', 'employment_type' => 'part_time']);
        $this->createJob($company, ['description' => 'PHP', 'workplace_type' => 'remote']);

        $page = $this->app->make(JobRepositoryInterface::class)
            ->paginatePublished(JobFiltersDto::fromInput('php', 'WAR', 'full_time', 'hybrid'));

        $this->assertSame([$description->id, $title->id], array_column($page->items(), 'id'));
    }

    public function test_search_and_location_treat_like_special_characters_literally(): void
    {
        $company = User::factory()->employer()->create()->companies()->create(['name' => 'Acme']);
        $match = ['title' => 'PHP! 100%_API', 'location' => 'Zone! 50%_A'];
        $visible = $this->createJob($company, $match);
        $this->createJob($company, ['title' => 'PHP! 100XX_API'] + $match);
        $this->createJob($company, ['title' => 'PHP! 100%XAPI'] + $match);
        $this->createJob($company, ['location' => 'Zone! 50XX_A'] + $match);
        $this->createJob($company, ['location' => 'Zone! 50%XA'] + $match);

        $page = $this->app->make(JobRepositoryInterface::class)
            ->paginatePublished(JobFiltersDto::fromInput('! 100%_', '! 50%_', '', ''));

        $this->assertSame([$visible->id], array_column($page->items(), 'id'));
    }

    #[DataProvider('listingCounts')]
    public function test_it_orders_by_creation_time_then_id_and_loads_companies_in_constant_queries(int $count): void
    {
        $this->freezeTime();
        $owner = User::factory()->employer()->create();
        $ids = [];
        for ($i = 1; $i <= $count; $i++) {
            $company = $owner->companies()->create(['name' => "Company $i"]);
            $job = $this->createJob($company);
            if ($i > 20) {
                $job->forceFill(['created_at' => now()->subDay()])->save();
            } else {
                $ids[] = $job->id;
            }
        }

        $repository = $this->app->make(JobRepositoryInterface::class);
        $this->expectsDatabaseQueryCount(3);
        $page = $repository->paginatePublished(JobFiltersDto::fromInput('', '', '', ''));

        $this->assertSame(20, $page->perPage());
        $this->assertSame($count, $page->total());
        $this->assertSame(array_reverse($ids), array_column($page->items(), 'id'));
        foreach ($page->items() as $job) {
            $this->assertTrue($job->relationLoaded('company'));
        }
    }

    public static function listingCounts(): array
    {
        return [
            'one listing' => [1],
            'full page with overflow' => [21],
        ];
    }

    private function createJob(Company $company, array $attributes = []): Job
    {
        return $company->jobs()->create($attributes + [
            'title' => 'Developer',
            'description' => 'Build APIs.',
            'location' => 'Warsaw',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'status' => JobStatus::Published,
        ]);
    }
}
