<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CompanyPolicy
{
    public function update(User $user, Company $company): Response
    {
        return $user->id === $company->user_id && $company->blocked_at === null
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function view(User $user, Company $company): Response
    {
        return $user->id === $company->user_id && $company->blocked_at === null
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function delete(User $user, Company $company): Response
    {
        return $user->id === $company->user_id && $company->blocked_at === null
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
