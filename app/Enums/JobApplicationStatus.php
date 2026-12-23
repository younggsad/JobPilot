<?php

namespace App\Enums;

enum JobApplicationStatus: string
{
    case Submitted = 'submitted';
    case InReview = 'in_review';
    case Interview = 'interview';
    case Offer = 'offer';
    case Rejected = 'rejected';

    public function canTransitionTo(self $next): bool
    {
        $allowed = match ($this) {
            self::Submitted => [self::InReview, self::Rejected],
            self::InReview => [self::Interview, self::Rejected],
            self::Interview => [self::Offer, self::Rejected],
            self::Offer, self::Rejected => [],
        };

        return in_array($next, $allowed, true);
    }
}
