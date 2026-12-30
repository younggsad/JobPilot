<?php

namespace App\Services\CandidateProfile;

use App\Models\User;
use App\Services\Resume\ReplaceResumeService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class UpdateCandidateProfile
{
    public function __construct(private readonly ReplaceResumeService $resumes) {}

    /** @param array<string, string|null> $fields */
    public function execute(User $actor, array $fields, ?UploadedFile $resume = null): void
    {
        if ($resume !== null) {
            $this->resumes->replace($actor, $resume, $fields);

            return;
        }

        DB::transaction(function () use ($actor, $fields): void {
            if (! CandidateProfile::lockAndFill($actor, $fields)->save()) {
                throw new RuntimeException('Could not save the candidate profile.');
            }
        });
    }
}
