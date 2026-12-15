<?php

namespace App\Actions\EmployerApplication;

use App\Enums\EmployerApplicationStatus;
use App\Models\EmployerApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateEmployerApplication
{
    /**
     * Create an employer application for the given user.
     *
     * @param array{
     *     company_name: string,
     *     company_website?: string|null,
     *     description?: string|null
     * } $data
     */
    public function execute(User $user, array $data): EmployerApplication
    {
        return DB::transaction(function () use ($user, $data): EmployerApplication {
            if (! $user->canSubmitEmployerApplication()) {
                throw ValidationException::withMessages([
                    'role' => 'You cannot submit a new employer application.',
                ]);
            }

            return $user->employerApplications()->create([
                'company_name' => $data['company_name'],
                'company_website' => $data['company_website'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => EmployerApplicationStatus::Pending,
            ]);
        });
    }
}
