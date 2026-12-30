<?php

namespace App\Http\Controllers\Web\Resumes;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadResumeController extends Controller
{
    public function __invoke(User $user): StreamedResponse
    {
        Gate::authorize('downloadResume', $user);

        $path = $user->resume_path;
        abort_if($path === null || $path === '', 404);

        // Cleanup may remove the path before Symfony sends the response body.
        $stream = Storage::disk('local')->readStream($path);
        abort_unless(is_resource($stream), 404);

        $metadata = fstat($stream);
        if ($metadata === false) {
            fclose($stream);
            abort(404);
        }

        return response()->streamDownload(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 'resume.pdf', [
            'Content-Type' => 'application/pdf',
            'Content-Length' => (string) $metadata['size'],
        ]);
    }
}
