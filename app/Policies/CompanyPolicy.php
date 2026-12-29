<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CompanyPolicy
{
    public function setBlocked(User $actor, Company $company): bool
    {
        return $actor->isActiveAdmin();
    }

    public function viewAny(User $user): bool
    {
        return $user->isEmployer() && $user->hasVerifiedEmail() && $user->blocked_at === null;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function deleteAsAdmin(User $user, Company $company): bool
    {
        return $user->isActiveAdmin();
    }

    public function view(User $user, Company $company): Response
    {
        return $this->viewAny($user) && $user->id === $company->user_id && $company->blocked_at === null
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Company $company): Response
    {
        return $this->view($user, $company);
    }

    public function delete(User $user, Company $company): Response
    {
        return $this->view($user, $company);
    }
}
