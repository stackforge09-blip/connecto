<?php

namespace App\Enums;

enum BusinessOnboardingStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case PendingVerification = 'pending_verification';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
}
