<?php

namespace App\Actions\EmployerApplication;

use App\Enums\EmployerApplicationStatus;
use App\Models\EmployerApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelEmployerApplication
{
    public function execute(User $user, EmployerApplication $application): EmployerApplication
    {
        return DB::transaction(function () use ($user, $application): EmployerApplication {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($user->isActiveEmployee(), 403);

            $lockedApplication = EmployerApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            abort_unless($lockedApplication->user_id === $user->id, 404);

            if ($lockedApplication->status !== EmployerApplicationStatus::Pending) {
                throw ValidationException::withMessages([
                    'application' => 'This application can no longer be cancelled.',
                ]);
            }

            $lockedApplication->status = EmployerApplicationStatus::Cancelled;
            $lockedApplication->save();

            return $lockedApplication;
        }, attempts: 3);
    }
}
