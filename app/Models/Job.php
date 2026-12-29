<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Enums\JobStatus;
use App\Enums\WorkplaceType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property JobStatus $status
 */
#[Fillable([
    'title',
    'description',
    'location',
    'employment_type',
    'workplace_type',
    'salary_min',
    'salary_max',
    'currency',
    'status',
])]
class Job extends Model
{
    /**
     * @param  Builder<Job>  $query
     * @return Builder<Job>
     */
    public function scopeAvailableToEmployer(Builder $query, User $owner): Builder
    {
        return $query->available()
            ->whereHas('company', fn (Builder $company) => $company->where('user_id', $owner->id));
    }

    /** @param Builder<Job> $query
     * @return Builder<Job>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->whereHas('company', fn (Builder $company) => $company
            ->whereNull('blocked_at')
            ->whereHas('user', fn (Builder $owner) => $owner->whereNull('blocked_at')));
    }

    public function isPublishedAndAvailable(): bool
    {
        return self::query()->available()->whereKey($this)->where('status', JobStatus::Published)->exists();
    }

    protected $table = 'job_listings';

    protected function casts(): array
    {
        return [
            'status' => JobStatus::class,
            'employment_type' => EmploymentType::class,
            'workplace_type' => WorkplaceType::class,
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return HasMany<JobApplication, $this> */
    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }
}
