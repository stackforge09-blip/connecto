<?php

namespace App\Enums;

enum BusinessStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Published = 'published';
    case Suspended = 'suspended';
    case Archived = 'archived';
}
