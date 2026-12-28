<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class JobListingRemovedByModerator implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  list<array{reportId: int, userId: int, jobTitle: string}>  $reports
     */
    public function __construct(
        public readonly int $jobId,
        public readonly string $jobTitle,
        public readonly int $employerId,
        public readonly string $reason,
        public readonly array $reports,
    ) {}
}
