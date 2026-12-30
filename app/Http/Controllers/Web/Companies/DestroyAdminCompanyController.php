<?php

namespace App\Http\Controllers\Web\Companies;

use App\Models\Company;
use App\Services\Company\DeleteCompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class DestroyAdminCompanyController
{
    public function __invoke(Request $request, Company $company, DeleteCompanyService $service): RedirectResponse
    {
        $service->executeAsAdmin($request->user(), $company);

        return redirect()->route('admin.companies.index');
    }
}
