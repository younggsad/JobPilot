<?php

namespace App\Services\Support;

use App\Enums\UserRole;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\SupportTicketUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class CreateSupportTicket
{
    public function execute(User $actor, string $subject, string $message, string $requestId): SupportTicket
    {
        return DB::transaction(function () use ($actor, $subject, $message, $requestId): SupportTicket {
            $author = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($author)->authorize('create', SupportTicket::class);

            $existing = SupportTicket::query()
                ->where('user_id', $author->id)
                ->where('request_id', $requestId)
                ->first();

            if ($existing) {
                if ($existing->subject !== $subject || $existing->message !== $message) {
                    throw ValidationException::withMessages([
                        'subject' => 'This form was already submitted. Reload the page to send another request.',
                    ]);
                }

                return $existing;
            }

            $ticket = SupportTicket::query()->create([
                'request_id' => $requestId,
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
