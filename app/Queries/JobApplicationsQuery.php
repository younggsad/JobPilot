<?php

namespace App\Queries;

use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class JobApplicationsQuery
{
    /** @return LengthAwarePaginator<int, JobApplication> */
    public function paginateOwn(User $candidate): LengthAwarePaginator
    {
        return $this->paginate($this->own($candidate));
    }

    /** @return LengthAwarePaginator<int, JobApplication> */
    public function paginateIncoming(User $employer): LengthAwarePaginator
    {
        return $this->paginate($this->incoming($employer));
    }

    public function findOwn(User $candidate, int $id): JobApplication
    {
        return $this->own($candidate)->findOrFail($id);
    }

    public function findIncoming(User $employer, int $id): JobApplication
    {
        return $this->incoming($employer)->findOrFail($id);
    }

    /** @return Builder<JobApplication> */
    private function own(User $candidate): Builder
    {
        return $candidate->jobApplications()->getQuery()->visible()->with('job.company');
    }

    /** @return Builder<JobApplication> */
    private function incoming(User $employer): Builder
    {
        return JobApplication::query()->incomingFor($employer)->with(['job.company', 'user']);
    }

    /**
     * @param  Builder<JobApplication>  $applications
     * @return LengthAwarePaginator<int, JobApplication>
     */
    private function paginate(Builder $applications): LengthAwarePaginator
    {
        return $applications->latest()->orderByDesc('id')->paginate(10);
    }
}
