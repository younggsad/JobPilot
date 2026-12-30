<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;

final class SupportTicketPolicy
{
    public function create(User $actor): bool
    {
        return $actor->isActiveEmployee() || $actor->isActiveEmployer();
    }

    public function reply(User $actor, SupportTicket $ticket): bool
    {
        return $actor->isActiveAdmin();
    }
}
