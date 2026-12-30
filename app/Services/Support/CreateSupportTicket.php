<?php

namespace App\Services\Support;

use App\Enums\UserRole;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\SupportTicketUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CreateSupportTicket
{
    public function execute(User $actor, string $subject, string $message): SupportTicket
    {
        return DB::transaction(function () use ($actor, $subject, $message): SupportTicket {
            $author = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($author)->authorize('create', SupportTicket::class);

            $ticket = SupportTicket::query()->create([
                'user_id' => $author->id,
                'subject' => $subject,
                'message' => $message,
            ]);

            User::query()->where('role', UserRole::Admin)->eachById(function (User $admin) use ($ticket): void {
                $admin->notifyNow(new SupportTicketUpdated($ticket->id, $ticket->subject, false));
            });

            return $ticket;
        });
    }
}
