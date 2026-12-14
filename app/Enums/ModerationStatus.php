<?php

namespace App\Enums;

enum ModerationStatus: string
{
    case Open = 'open';
    case InReview = 'in_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Escalated = 'escalated';
    case Resolved = 'resolved';
}
