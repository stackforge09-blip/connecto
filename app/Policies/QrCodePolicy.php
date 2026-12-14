<?php

namespace App\Policies;

use App\Enums\UserStatus;
use App\Models\QrCode;
use App\Models\User;

class QrCodePolicy
{
    public function view(User $user, QrCode $qrCode): bool
    {
        return $this->ownsQrBusiness($user, $qrCode) || ($user->status === UserStatus::Active && $user->isSuperAdmin());
    }

    public function update(User $user, QrCode $qrCode): bool
    {
        return $this->ownsQrBusiness($user, $qrCode);
    }

    public function delete(User $user, QrCode $qrCode): bool
    {
        return $this->ownsQrBusiness($user, $qrCode);
    }

    private function ownsQrBusiness(User $user, QrCode $qrCode): bool
    {
        return $user->status === UserStatus::Active
            && $user->isBusinessOwner()
            && (int) $qrCode->business?->owner_id === (int) $user->id;
    }
}
