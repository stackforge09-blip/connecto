<?php

namespace App\Enums;

enum ModerationReason: string
{
    case Spam = 'spam';
    case FakeListing = 'fake_listing';
    case InappropriateContent = 'inappropriate_content';
    case Duplicate = 'duplicate';
    case PolicyViolation = 'policy_violation';
    case VerificationAudit = 'verification_audit';
    case Other = 'other';
}
