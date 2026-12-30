<?php

namespace App\Services\Support;

use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\SupportTicketUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ReplyToSupportTicket
{
    public function execute(User $actor, SupportTicket $ticket, string $reply): void
    {
        DB::transaction(function () use ($actor, $ticket, $reply): void {
            $admin = User::query()->lockForUpdate()->findOrFail($actor->id);
            $current = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            Gate::forUser($admin)->authorize('reply', $current);

            if ($current->replied_at !== null) {
                throw ValidationException::withMessages(['reply' => 'This request has already been answered.']);
            }

            $current->update(['reply' => $reply, 'replied_by' => $admin->id, 'replied_at' => now()]);
            $current->user->notifyNow(new SupportTicketUpdated($current->id, $current->subject, true));
        });
    }
}
