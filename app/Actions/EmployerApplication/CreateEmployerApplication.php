<?php

namespace App\Actions\EmployerApplication;

use App\Dto\EmployerApplication\EmployerApplicationData;
use App\Enums\EmployerApplicationStatus;
use App\Models\EmployerApplication;
use App\Models\User;
use App\Notifications\EmployerApplicationReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateEmployerApplication
{
    public function execute(User $user, EmployerApplicationData $data, bool $duringRegistration = false): EmployerApplication
    {
        return DB::transaction(function () use ($user, $data, $duringRegistration): EmployerApplication {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ((! $duringRegistration && ! $lockedUser->hasVerifiedEmail()) || ! $lockedUser->canSubmitEmployerApplication()) {
                throw ValidationException::withMessages([
                    'role' => 'You cannot submit a new employer application.',
                ]);
            }

            $application = $lockedUser->employerApplications()->create([
                'company_name' => $data->companyName,
                'company_website' => $data->companyWebsite,
                'description' => $data->description,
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
