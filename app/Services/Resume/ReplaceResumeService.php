<?php

namespace App\Services\Resume;

use App\Jobs\DeleteReplacedResumeJob;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ReplaceResumeService
{
    /** @param array<string, string|null> $profile */
    public function replace(User $user, UploadedFile $file, array $profile = []): void
    {
        DB::transaction(function () use ($user, $file, $profile): void {
            $name = Str::uuid().'.pdf';
            $path = 'resumes/'.$name;

            // Register compensation before writing, but take the row lock only after upload.
            DB::afterRollBack(fn () => rescue(fn () => ResumeFile::deleteIfUnused($path)));

            if (Storage::disk('local')->putFileAs('resumes', $file, $name) === false) {
                throw ValidationException::withMessages(['resumeUpload' => 'Could not store the resume.']);
            }

            $this->changePath($user, $path, $profile);
        });
    }

    public function delete(User $user): void
    {
        DB::transaction(fn () => $this->changePath($user, null, []));
    }

    /** @param array<string, string|null> $profile */
    private function changePath(User $user, ?string $path, array $profile): void
    {
        $candidate = User::query()->lockForUpdate()->findOrFail($user->id);
        abort_unless($candidate->isEmployee() && ! $candidate->blocked_at, 403);

        $oldPath = $candidate->resume_path;
        $candidate->forceFill(array_intersect_key($profile, array_flip([
            'name', 'city', 'contact_details', 'experience_summary', 'skills', 'resume_text',
        ])));
        $candidate->resume_path = $path;

        if (! $candidate->save()) {
            throw new RuntimeException('Could not save the resume.');
        }

        if (! $oldPath || $oldPath === $path) {
            return;
        }

        if ($path === null) {
            DB::afterCommit(fn () => rescue(fn () => ResumeFile::deleteIfUnused($oldPath)));

            return;
        }

        $this->scheduleReplacedResumeDeletion($oldPath);
    }

    private function scheduleReplacedResumeDeletion(string $oldPath): void
    {
        DB::afterCommit(function () use ($oldPath): void {
            try {
                Bus::dispatch(new DeleteReplacedResumeJob($oldPath));
            } catch (Throwable $exception) {
                $context = ['path_sha256' => hash('sha256', $oldPath)];
                rescue(fn () => Log::warning('Resume cleanup dispatch failed. Trying synchronous deletion.', $context + [
                    'exception_class' => $exception::class,
                    'code' => $exception->getCode(),
                ]), report: false);

                try {
                    ResumeFile::deleteIfUnused($oldPath);
                } catch (Throwable $cleanupException) {
                    rescue(fn () => Log::error('Resume cleanup fallback failed. Manual review required.', $context + [
                        'exception_class' => $cleanupException::class,
                        'code' => $cleanupException->getCode(),
                    ]), report: false);
                }
            }
        });
    }
}
