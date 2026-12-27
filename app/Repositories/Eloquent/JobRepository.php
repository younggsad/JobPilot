<?php

namespace App\Repositories\Eloquent;

use App\Dto\Job\CreateJobDto;
use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\Job;
use App\Repositories\Interfaces\JobRepositoryInterface;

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
}
