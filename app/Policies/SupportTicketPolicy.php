<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;

final class SupportTicketPolicy
{
    public function create(User $actor): bool
    {
        return ($actor->isEmployee() || $actor->isEmployer())
            && $actor->hasVerifiedEmail() && $actor->blocked_at === null;
    }

    public function reply(User $actor, SupportTicket $ticket): bool
    {
        return $actor->isActiveAdmin();
    }
}
