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
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->download($path, 'resume.pdf');
    }
}
