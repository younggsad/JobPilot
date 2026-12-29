<?php

namespace App\Services\Company;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class DeleteCompanyService
{
    public function execute(User $actor, Company $company): void
    {
        $this->remove($actor, $company, 'delete');
    }

    public function executeAsAdmin(User $actor, Company $company): void
    {
        $this->remove($actor, $company, 'deleteAsAdmin');
    }

    private function remove(User $actor, Company $company, string $ability): void
    {
        DB::transaction(function () use ($actor, $company, $ability): void {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $company = Company::query()->lockForUpdate()->findOrFail($company->id);
            Gate::forUser($actor)->authorize($ability, $company);

            $company->jobs()->delete();
            $company->delete();
        });
    }
}
