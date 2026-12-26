<?php

namespace App\Repositories\Interfaces;

use App\Dto\Job\CreateJobDto;
use App\Models\Company;
use App\Models\Job;

interface JobRepositoryInterface
{
    public function createDraft(Company $company, CreateJobDto $data): Job;
}
