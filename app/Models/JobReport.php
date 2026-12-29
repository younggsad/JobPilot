<?php

namespace App\Models;

use App\Enums\JobReportStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property JobReportStatus $status
 */
#[Fillable(['user_id', 'job_id', 'job_title', 'reason', 'status', 'review_reason', 'reviewed_by', 'reviewed_at'])]
class JobReport extends Model
{
    protected $attributes = ['status' => JobReportStatus::Pending->value];

    protected function casts(): array
    {
        return ['status' => JobReportStatus::class, 'reviewed_at' => 'datetime'];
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
