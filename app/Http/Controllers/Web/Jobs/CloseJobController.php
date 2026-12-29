<?php

namespace App\Http\Controllers\Web\Jobs;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Services\Job\CloseJobService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CloseJobController extends Controller
{
    public function __invoke(Request $request, Job $job, CloseJobService $service): RedirectResponse
    {
        $service->execute($request->user(), $job);

        return redirect()->route('jobs.show', $job);
    }
}
