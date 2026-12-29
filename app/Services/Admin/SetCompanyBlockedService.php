<?php

namespace App\Services\Admin;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class SetCompanyBlockedService
{
    public function execute(User $actor, Company $company, bool $blocked): Company
    {
        return DB::transaction(function () use ($actor, $company, $blocked): Company {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $company = Company::query()->lockForUpdate()->findOrFail($company->id);
            Gate::forUser($actor)->authorize('setBlocked', $company);

            if (($company->blocked_at !== null) !== $blocked) {
                $company->forceFill(['blocked_at' => $blocked ? now() : null])->save();
            }

            return $company;
        });
    }
}
