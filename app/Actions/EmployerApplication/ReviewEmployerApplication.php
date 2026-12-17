<?php

namespace App\Actions\EmployerApplication;

use App\Enums\EmployerApplicationStatus;
use App\Enums\UserRole;
use App\Models\EmployerApplication;
use App\Notifications\EmployerApplicationReviewed;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewEmployerApplication
{
    public function execute(
        EmployerApplication $application,
        EmployerApplicationStatus $status,
        ?string $rejectionReason = null,
    ): EmployerApplication {
        if (! auth()->user()?->isAdmin()) {
            throw new AuthorizationException(
                'Only administrators can review employer applications.'
            );
        }

        if ($status === EmployerApplicationStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => 'An application cannot be reviewed with pending status.',
            ]);
        }

        if (
            $status === EmployerApplicationStatus::Rejected
            && blank($rejectionReason)
        ) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'A rejection reason is required.',
            ]);
        }

        return DB::transaction(function () use (
            $application,
            $status,
            $rejectionReason,
        ): EmployerApplication {
            $application = EmployerApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            if ($application->status !== EmployerApplicationStatus::Pending) {
                throw ValidationException::withMessages([
                    'application' => 'This application has already been reviewed.',
                ]);
            }

            $application->status = $status;
            $application->reviewed_at = Carbon::now();
            $application->rejection_reason = $status === EmployerApplicationStatus::Rejected
                ? trim($rejectionReason)
                : null;

            $application->save();

            if ($status === EmployerApplicationStatus::Approved) {
                $user = $application->user;
                $user->role = UserRole::Employer;
                $user->save();
            }

            $application->user->notify(new EmployerApplicationReviewed(
                applicationId: $application->id,
                companyName: $application->company_name,
                status: $application->status,
                rejectionReason: $application->rejection_reason,
            ));

            return $application;
        });
    }
}
