<?php

namespace App\Services\Job;

use App\Dto\Job\CreateJobDto;
use App\Models\Job;
use App\Models\User;
use App\Repositories\Interfaces\JobRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateJobService
{
    public function __construct(
        private readonly JobRepositoryInterface $jobs,
    ) {}

    public function execute(User $actor, CreateJobDto $data): Job
    {
        return DB::transaction(function () use ($actor, $data): Job {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);

            Gate::forUser($lockedActor)->authorize('create', Job::class);

            $company = $lockedActor->companies()
                ->whereNull('blocked_at')
                ->lockForUpdate()
                ->findOrFail($data->companyId);

            return $this->jobs->createDraft($company, $data);
        });
    }
}
