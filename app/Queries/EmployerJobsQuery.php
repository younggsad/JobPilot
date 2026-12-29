<?php

namespace App\Queries;

use App\Models\Job;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EmployerJobsQuery
{
    /** @return LengthAwarePaginator<int, Job> */
    public function paginate(User $owner): LengthAwarePaginator
    {
        return Job::query()
            ->availableToEmployer($owner)
            ->with('company')
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);
    }
}
