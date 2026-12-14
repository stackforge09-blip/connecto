<?php

namespace App\Policies;

use App\Enums\UserStatus;
use App\Models\Inquiry;
use App\Models\User;

class InquiryPolicy
{
    public function view(User $user, Inquiry $inquiry): bool
    {
        if ($user->status !== UserStatus::Active) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($inquiry->user_id && (int) $inquiry->user_id === (int) $user->id) {
            return true;
        }

        return $user->isBusinessOwner() && (int) $inquiry->business?->owner_id === (int) $user->id;
    }

    public function update(User $user, Inquiry $inquiry): bool
    {
        return $user->status === UserStatus::Active
            && $user->isBusinessOwner()
            && (int) $inquiry->business?->owner_id === (int) $user->id;
    }
}
