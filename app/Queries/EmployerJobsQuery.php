<?php

namespace App\Queries;

use App\Models\Job;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EmployerJobsQuery
{
    /** @return LengthAwarePaginator<int, Job> */
    public function paginate(User $owner): LengthAwarePaginator
    {
        return Job::query()
            ->available()
            ->whereHas('company', fn (Builder $query) => $query->where('user_id', $owner->id))
            ->with('company')
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);
    }
}
