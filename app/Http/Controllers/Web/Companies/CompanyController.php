<?php

namespace App\Http\Controllers\Web\Companies;

use App\Http\Controllers\Controller;
use App\Http\Requests\Company\StoreCompanyRequest;
use App\Http\Requests\Company\UpdateCompanyRequest;
use App\Models\Company;
use App\Services\Company\CreateCompanyService;
use App\Services\Company\DeleteCompanyService;
use App\Services\Company\UpdateCompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Company::class);

        return view('companies.index', ['companies' => $request->user()->companies()->latest()->get()]);
    }

    public function show(Company $company): View
    {
        Gate::authorize('view', $company);

        return view('companies.show', ['company' => $company]);
    }

    public function create(): View
    {
        Gate::authorize('create', Company::class);

        return view('companies.create');
    }

    public function store(StoreCompanyRequest $request, CreateCompanyService $service): RedirectResponse
    {
        $service->execute($request->user(), $request->toDto());

        return redirect()->route('companies.index');
    }

    public function edit(Company $company): View
    {
        Gate::authorize('update', $company);

        return view('companies.edit', [
            'company' => $company,
        ]);
    }

    public function update(UpdateCompanyRequest $request, Company $company, UpdateCompanyService $service): RedirectResponse
    {
        $service->execute($request->user(), $company, $request->toDto());

        return redirect()->route('companies.index');
    }

    public function destroy(Request $request, Company $company, DeleteCompanyService $service): RedirectResponse
    {
        $service->execute($request->user(), $company);

        return redirect()->route('companies.index');
    }
}
