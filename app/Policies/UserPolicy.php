<?php

namespace App\Policies;

use App\Enums\UserStatus;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->status === UserStatus::Active && $actor->isSuperAdmin();
    }

    public function activate(User $actor, User $target): bool
    {
        return $actor->status === UserStatus::Active && $actor->isSuperAdmin();
    }

    public function suspend(User $actor, User $target): bool
    {
        return $actor->status === UserStatus::Active
            && $actor->isSuperAdmin()
            && (int) $actor->id !== (int) $target->id;
    }

    public function deactivate(User $actor, User $target): bool
    {
        if ($actor->status !== UserStatus::Active) {
            return false;
        }

        if ($actor->isSuperAdmin() && (int) $actor->id !== (int) $target->id) {
            return true;
        }

        return (int) $actor->id === (int) $target->id && ! $actor->isSuperAdmin();
    }
}
