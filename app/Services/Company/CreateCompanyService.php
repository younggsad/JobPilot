<?php

namespace App\Services\Company;

use App\Dto\Company\CompanyData;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CreateCompanyService
{
    public function execute(User $actor, CompanyData $data): void
    {
        DB::transaction(function () use ($actor, $data): void {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('create', Company::class);

            $actor->companies()->create($data->attributes());
        });
    }
}
