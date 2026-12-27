<?php

namespace App\Repositories\Interfaces;

use App\Dto\Job\CreateJobDto;
use App\Dto\Job\JobFiltersDto;
use App\Models\Company;
use App\Models\Job;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface JobRepositoryInterface
{
    public function createDraft(Company $company, CreateJobDto $data): Job;

    /** @return LengthAwarePaginator<int, Job> */
    public function paginatePublished(JobFiltersDto $filters): LengthAwarePaginator;
}
