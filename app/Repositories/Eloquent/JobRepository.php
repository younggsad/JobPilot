<?php

namespace App\Repositories\Eloquent;

use App\Dto\Job\CreateJobDto;
use App\Dto\Job\JobFiltersDto;
use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\Job;
use App\Repositories\Interfaces\JobRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class JobRepository implements JobRepositoryInterface
{
    public function createDraft(Company $company, CreateJobDto $data): Job
    {
        return $company->jobs()->create([
            'title' => $data->title,
            'description' => $data->description,
            'location' => $data->location,
            'employment_type' => $data->employmentType,
            'workplace_type' => $data->workplaceType,
            'salary_min' => $data->salaryMin,
            'salary_max' => $data->salaryMax,
            'currency' => $data->currency,
            'status' => JobStatus::Draft,
        ]);
    }

    /** @return LengthAwarePaginator<int, Job> */
    public function paginatePublished(JobFiltersDto $filters): LengthAwarePaginator
    {
        $query = Job::query()
            ->available()
            ->where('status', JobStatus::Published)
            ->with('company');

        if ($filters->search !== '') {
            $pattern = $this->likePattern($filters->search);

            $query->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(description) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('company', fn (Builder $companyQuery) => $companyQuery
                        ->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]));
            });
        }

        if ($filters->location !== '') {
            $query->whereRaw("LOWER(location) LIKE ? ESCAPE '!'", [$this->likePattern($filters->location)]);
        }

        if ($filters->employmentType !== null) {
            $query->where('employment_type', $filters->employmentType);
        }

        if ($filters->workplaceType !== null) {
            $query->where('workplace_type', $filters->workplaceType);
        }

        return $query
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);
    }

    private function likePattern(string $value): string
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($value));

        return '%'.$escaped.'%';
    }
}
