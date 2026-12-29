<?php

namespace App\Repositories\Interfaces;

use App\Dto\Job\JobData;
use App\Dto\Job\JobFiltersDto;
use App\Models\Company;
use App\Models\Job;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface JobRepositoryInterface
{
    public function createDraft(Company $company, JobData $data): Job;

    public function update(Job $job, Company $company, JobData $data): Job;

    /** @return LengthAwarePaginator<int, Job> */
    public function paginatePublished(JobFiltersDto $filters): LengthAwarePaginator;
}
