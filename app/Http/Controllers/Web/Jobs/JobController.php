<?php

namespace App\Http\Controllers\Web\Jobs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Job\StoreJobRequest;
use App\Http\Requests\Job\UpdateJobRequest;
use App\Models\Company;
use App\Models\Job;
use App\Queries\EmployerJobsQuery;
use App\Services\Job\CreateJobService;
use App\Services\Job\DeleteJobService;
use App\Services\Job\UpdateJobService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JobController extends Controller
{
    public function index(Request $request, EmployerJobsQuery $jobs): View
    {
        Gate::authorize('viewAny', Job::class);

        return view('jobs.index', ['jobs' => $jobs->paginate($request->user())]);
    }

    public function show(Job $job): View
    {
        Gate::authorize('view', $job);

        return view('jobs.show', ['job' => $job->load('company')]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Job::class);

        return view('jobs.create', [
            'companies' => $this->companies($request),
        ]);
    }

    public function store(StoreJobRequest $request, CreateJobService $service): RedirectResponse
    {
        $service->execute($request->user(), $request->toDto());

        return redirect()->route('jobs.index');
    }

    public function edit(Request $request, Job $job): View
    {
        Gate::authorize('update', $job);

        return view('jobs.edit', [
            'job' => $job,
            'companies' => $this->companies($request),
        ]);
    }

    public function update(UpdateJobRequest $request, Job $job, UpdateJobService $service): RedirectResponse
    {
        $service->execute($request->user(), $job, $request->toDto(), $request->integer('original_company_id'));

        return redirect()->route('jobs.show', $job);
    }

    public function destroy(Request $request, Job $job, DeleteJobService $service): RedirectResponse
    {
        $service->execute($request->user(), $job);

        return redirect()->route('jobs.index');
    }

    /** @return Collection<int, Company> */
    private function companies(Request $request): Collection
    {
        return $request->user()->companies()->whereNull('blocked_at')->orderBy('name')->get();
    }
}
