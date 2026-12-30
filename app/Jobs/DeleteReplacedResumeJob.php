<?php

namespace App\Jobs;

use App\Services\Resume\ResumeFile;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DeleteReplacedResumeJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public function __construct(public readonly string $oldPath) {}

    public function handle(): void
    {
        ResumeFile::deleteIfUnused($this->oldPath);
    }
}
