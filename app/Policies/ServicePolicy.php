<?php

namespace App\Policies;

use App\Enums\UserStatus;
use App\Models\Service;
use App\Models\User;

class ServicePolicy
{
    public function view(User $user, Service $service): bool
    {
        return $this->ownsServiceBusiness($user, $service) || ($user->status === UserStatus::Active && $user->isSuperAdmin());
    }

    public function update(User $user, Service $service): bool
    {
        return $this->ownsServiceBusiness($user, $service);
    }

    public function delete(User $user, Service $service): bool
    {
        return $this->ownsServiceBusiness($user, $service);
    }

    private function ownsServiceBusiness(User $user, Service $service): bool
    {
        return $user->status === UserStatus::Active
            && $user->isBusinessOwner()
            && (int) $service->business?->owner_id === (int) $user->id;
    }
}
