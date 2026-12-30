<?php

namespace App\Services\Job;

use App\Dto\Job\JobData;
use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use App\Repositories\Interfaces\JobRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateJobService
{
    public function __construct(
        private readonly JobRepositoryInterface $jobs,
    ) {}

    public function execute(User $actor, Job $job, JobData $data, ?int $originalCompanyId = null): Job
    {
        $sourceId = $job->getRawOriginal('company_id');

        return DB::transaction(function () use ($actor, $job, $data, $sourceId, $originalCompanyId): Job {
            $owner = User::query()->lockForUpdate()->findOrFail($actor->id);
            $companies = $owner->companies()
                ->whereKey([$sourceId, $data->companyId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $current = Job::query()->lockForUpdate()->findOrFail($job->id);
            Gate::forUser($owner)->authorize('update', $current);

            if ($current->company_id !== $sourceId || ($originalCompanyId !== null && $originalCompanyId !== $sourceId)) {
                throw ValidationException::withMessages([
                    'company_id' => 'The company has changed. Reload the page before editing.',
                ]);
            }

            $target = $companies->find($data->companyId);
            if (! $target || $target->blocked_at !== null) {
                throw (new ModelNotFoundException)->setModel(Company::class, [$data->companyId]);
            }

            if ($target->id !== $sourceId && $current->status !== JobStatus::Draft) {
                throw ValidationException::withMessages([
                    'company_id' => 'You can only change the company for a draft job.',
                ]);
            }

            return $this->jobs->update($current, $target, $data);
        });
    }
}
