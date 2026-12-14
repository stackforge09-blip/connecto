<?php

namespace App\Policies;

use App\Enums\UserStatus;
use App\Models\Business;
use App\Models\User;

class BusinessPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->status === UserStatus::Active
            && ($user->isBusinessOwner() || $user->isSuperAdmin());
    }

    public function view(User $user, Business $business): bool
    {
        if ($user->status !== UserStatus::Active) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isBusinessOwner() && (int) $business->owner_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->status === UserStatus::Active && $user->isBusinessOwner();
    }

    public function update(User $user, Business $business): bool
    {
        return $user->status === UserStatus::Active
            && $user->isBusinessOwner()
            && (int) $business->owner_id === (int) $user->id;
    }

    public function delete(User $user, Business $business): bool
    {
        return $user->status === UserStatus::Active
            && $user->isBusinessOwner()
            && (int) $business->owner_id === (int) $user->id;
    }

    public function manageCatalog(User $user, Business $business): bool
    {
        return $this->update($user, $business);
    }

    public function manageInquiries(User $user, Business $business): bool
    {
        return $this->update($user, $business);
    }

    public function manageQrCodes(User $user, Business $business): bool
    {
        return $this->update($user, $business);
    }

    public function submitVerification(User $user, Business $business): bool
    {
        return $this->update($user, $business);
    }
}
