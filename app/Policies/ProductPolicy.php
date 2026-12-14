<?php

namespace App\Policies;

use App\Enums\UserStatus;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function view(User $user, Product $product): bool
    {
        return $this->ownsProductBusiness($user, $product) || ($user->status === UserStatus::Active && $user->isSuperAdmin());
    }

    public function update(User $user, Product $product): bool
    {
        return $this->ownsProductBusiness($user, $product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->ownsProductBusiness($user, $product);
    }

    private function ownsProductBusiness(User $user, Product $product): bool
    {
        return $user->status === UserStatus::Active
            && $user->isBusinessOwner()
            && (int) $product->business?->owner_id === (int) $user->id;
    }
}
