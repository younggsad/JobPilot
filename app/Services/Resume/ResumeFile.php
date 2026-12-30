<?php

namespace App\Services\Resume;

use App\Jobs\DeleteReplacedResumeJob;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class ResumeFile
{
    public static function deleteOrQueueRetry(string $path): void
    {
        try {
            self::deleteIfUnused($path);
        } catch (Throwable $exception) {
            report($exception);
            rescue(fn () => Bus::dispatch(new DeleteReplacedResumeJob($path)));
        }
    }

    public static function deleteIfUnused(string $path): void
    {
        if (! preg_match('/\Aresumes\/[a-zA-Z0-9_-]+\.pdf\z/', $path)) {
            report(new InvalidArgumentException('Rejected an invalid resume path.'));

            return;
        }

        if (User::query()->where('resume_path', $path)->exists()) {
            return;
        }

        // The local adapter treats an already missing file as a successful deletion.
        if (! Storage::disk('local')->delete($path)) {
            throw new RuntimeException('Could not delete an unused resume.');
        }
    }
}
