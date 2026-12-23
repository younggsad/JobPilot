<?php

namespace App\Actions\EmployerApplication;

use App\Enums\EmployerApplicationStatus;
use App\Models\EmployerApplication;
use App\Models\User;
use App\Notifications\EmployerApplicationReceived;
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
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if (! $lockedUser->canSubmitEmployerApplication()) {
                throw ValidationException::withMessages([
                    'role' => 'You cannot submit a new employer application.',
                ]);
            }

            $application = $lockedUser->employerApplications()->create([
                'company_name' => $data['company_name'],
                'company_website' => $data['company_website'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => EmployerApplicationStatus::Pending,
            ]);

            $lockedUser->notify(new EmployerApplicationReceived(
                applicationId: $application->id,
                companyName: $application->company_name,
            ));

            return $application;
        }, attempts: 3);
    }
}
