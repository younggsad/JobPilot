<?php

namespace App\Services\Company;

use App\Dto\Company\CompanyData;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class UpdateCompanyService
{
    public function execute(User $actor, Company $company, CompanyData $data): void
    {
        DB::transaction(function () use ($actor, $company, $data): void {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $company = Company::query()->lockForUpdate()->findOrFail($company->id);
            Gate::forUser($actor)->authorize('update', $company);

            $company->update($data->attributes());
        });
    }
}
