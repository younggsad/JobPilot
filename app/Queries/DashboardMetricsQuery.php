<?php

namespace App\Queries;

use App\Enums\EmployerApplicationStatus;
use App\Enums\JobApplicationStatus;
use App\Enums\JobStatus;
use App\Models\EmployerApplication;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;

final class DashboardMetricsQuery
{
    /** @return list<array{label: string, value: int}> */
    public function forUser(User $user): array
    {
        if ($user->isAdmin()) {
            return [
                ['label' => 'Pending employer requests', 'value' => EmployerApplication::query()
                    ->where('status', EmployerApplicationStatus::Pending)->count()],
            ];
        }

        if ($user->isEmployer()) {
            return [
                ['label' => 'Companies', 'value' => $user->companies()->count()],
                ['label' => 'Published jobs', 'value' => Job::query()
                    ->availableToEmployer($user)->where('status', JobStatus::Published)->count()],
                ['label' => 'New applications', 'value' => JobApplication::query()
                    ->incomingFor($user)->where('status', JobApplicationStatus::Submitted)->count()],
            ];
        }

        $counts = $user->jobApplications()->visible()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            ['label' => 'My applications', 'value' => (int) $counts->sum()],
            ['label' => 'In progress', 'value' => (int) $counts->only([
                JobApplicationStatus::InReview->value,
                JobApplicationStatus::Interview->value,
            ])->sum()],
        ];
    }
}
