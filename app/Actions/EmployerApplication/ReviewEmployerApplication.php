<?php

namespace App\Actions\EmployerApplication;

use App\Enums\EmployerApplicationStatus;
use App\Enums\UserRole;
use App\Models\EmployerApplication;
use App\Models\User;
use App\Notifications\EmployerApplicationReviewed;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewEmployerApplication
{
    public function execute(
        User $actor,
        EmployerApplication $application,
        EmployerApplicationStatus $status,
        ?string $rejectionReason = null,
    ): EmployerApplication {
        return DB::transaction(function () use (
            $actor,
            $application,
            $status,
            $rejectionReason,
        ): EmployerApplication {
            $ownerId = EmployerApplication::query()->findOrFail($application->id)->user_id;
            $users = User::query()->whereKey([$actor->id, $ownerId])->orderBy('id')->lockForUpdate()->get();
            if (! $users->findOrFail($actor->id)->isActiveAdmin()) {
                throw new AuthorizationException('Only administrators can review employer applications.');
            }

            if (! in_array($status, [EmployerApplicationStatus::Approved, EmployerApplicationStatus::Rejected], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This review result is not allowed.',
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

            $user = $users->findOrFail($ownerId);
            $application = EmployerApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            if ($application->user_id !== $user->id || ! $user->isEmployee()) {
                throw ValidationException::withMessages([
                    'application' => 'Only an employee can apply for employer access.',
                ]);
            }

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
                $user->role = UserRole::Employer;
                $user->save();
            }

            $user->notify(new EmployerApplicationReviewed(
                applicationId: $application->id,
                companyName: $application->company_name,
                status: $application->status,
                rejectionReason: $application->rejection_reason,
            ));

            return $application;
        }, attempts: 3);
    }
}
