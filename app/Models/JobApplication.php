<?php

namespace App\Models;

use App\Enums\JobApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property JobApplicationStatus $status
 */
#[Fillable(['job_id', 'cover_letter'])]
class JobApplication extends Model
{
    /**
     * @param  Builder<JobApplication>  $query
     * @return Builder<JobApplication>
     */
    public function scopeIncomingFor(Builder $query, User $owner): Builder
    {
        return $query->visible()
            ->whereHas('job.company', fn (Builder $company) => $company->where('user_id', $owner->id));
    }

    /** @param Builder<JobApplication> $query
     * @return Builder<JobApplication>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereHas('user', fn (Builder $user) => $user->whereNull('blocked_at'))
            ->whereHas('job', fn (Builder $job) => $job
                ->whereHas('company', fn (Builder $company) => $company
                    ->whereNull('blocked_at')
                    ->whereHas('user', fn (Builder $owner) => $owner->whereNull('blocked_at'))));
    }

    protected function casts(): array
    {
        return [
            'status' => JobApplicationStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Job, $this> */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }
}
