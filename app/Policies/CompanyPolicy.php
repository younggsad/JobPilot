<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CompanyPolicy
{
    public function update(User $user, Company $company): Response
    {
        return $user->id === $company->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
