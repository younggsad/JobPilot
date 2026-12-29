<?php

namespace App\Enums;

enum JobReportStatus: string
{
    case Pending = 'pending';
    case Rejected = 'rejected';
    case Removed = 'removed';
}
