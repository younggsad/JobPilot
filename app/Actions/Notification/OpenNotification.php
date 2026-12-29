<?php

namespace App\Actions\Notification;

use App\Models\EmployerApplication;
use App\Models\JobApplication;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\EmployerApplicationReceived;
use App\Notifications\EmployerApplicationReviewed;
use App\Notifications\JobApplicationStatusChanged;
use App\Notifications\JobApplicationSubmitted;
use App\Notifications\JobRemovedByModerator;
use App\Notifications\JobReportReviewed;
use App\Notifications\SupportTicketUpdated;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class OpenNotification
{
    /** @return array{available: bool, url: ?string} */
    public function execute(User $actor, string $notificationId): array
    {
        abort_unless(Str::isUuid($notificationId), 404);

        return DB::transaction(function () use ($actor, $notificationId): array {
            $user = User::query()->sharedLock()->findOrFail($actor->id);
            abort_if($user->blocked_at !== null, 403);
            $notification = $user->notifications()->lockForUpdate()->findOrFail($notificationId);

            if (in_array($notification->type, [JobReportReviewed::class, JobRemovedByModerator::class], true)) {
                $notification->markAsRead();

                return ['available' => true, 'url' => null];
            }

            $url = $user->hasVerifiedEmail() ? $this->destination($user, $notification) : null;
            if ($url !== null) {
                $notification->markAsRead();
            }

            return ['available' => $url !== null, 'url' => $url];
        });
    }

    private function destination(User $user, DatabaseNotification $notification): ?string
    {
        $key = $notification->type === SupportTicketUpdated::class ? 'ticket_id' : 'application_id';
        $id = $notification->data[$key] ?? null;
        abort_unless(is_int($id) && $id > 0, 404);

        return match ($notification->type) {
            SupportTicketUpdated::class => $this->support($user, $id),
            EmployerApplicationReceived::class, EmployerApplicationReviewed::class => $this->employerApplication($user, $id),
            JobApplicationSubmitted::class => $this->jobApplication($user, $id, true),
            JobApplicationStatusChanged::class => $this->jobApplication($user, $id, false),
            default => abort(404),
        };
    }

    private function support(User $user, int $id): ?string
    {
        $ticket = SupportTicket::query()->find($id);
        if (! $ticket) {
            return null;
        }

        abort_unless($user->isAdmin() || $ticket->user_id === $user->id, 403);

        return route($user->isAdmin() ? 'admin.support.show' : 'support.show', $ticket);
    }

    private function employerApplication(User $user, int $id): ?string
    {
        $application = EmployerApplication::query()->find($id);
        if (! $application) {
            return null;
        }

        abort_unless($application->user_id === $user->id, 404);

        return route('employer-applications.show', $application);
    }

    private function jobApplication(User $user, int $id, bool $incoming): ?string
    {
        $application = $incoming
            ? JobApplication::query()->incomingFor($user)->find($id)
            : $user->jobApplications()->visible()->find($id);

        if (! $application) {
            abort_if(JobApplication::query()->visible()->whereKey($id)->exists(), 404);

            return null;
        }

        if ($incoming ? ! $user->isEmployer() : ! $user->isEmployee()) {
            return null;
        }

        return route($incoming ? 'incoming-applications.show' : 'applications.show', $application);
    }
}
