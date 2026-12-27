<?php

namespace App\Http\Controllers\Web\Jobs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Job\StoreJobRequest;
use App\Models\Job;
use App\Services\Job\CreateJobService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CreateJobController extends Controller
{
    public function create(Request $request): View
    {
        Gate::authorize('create', Job::class);

        return view('jobs.create', [
            'companies' => $request->user()->companies()->whereNull('blocked_at')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreJobRequest $request, CreateJobService $service): RedirectResponse
    {
        $service->execute($request->user(), $request->toDto());

        return redirect()->route('jobs.index');
    }
}
