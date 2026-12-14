<?php

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Business;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'membership_plan_id' => MembershipPlan::factory()->free(),
            'status' => SubscriptionStatus::Pending,
            'active_business_id' => null,
            'amount_paise' => 0,
            'currency' => 'INR',
            'starts_at' => null,
            'ends_at' => null,
            'activated_at' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
            'auto_renew' => false,
            'metadata' => null,
        ];
    }

    public function activeFree(): static
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => SubscriptionStatus::Active,
                'active_business_id' => $attributes['business_id'],
                'amount_paise' => 0,
                'starts_at' => now(),
                'ends_at' => null,
                'activated_at' => now(),
            ];
        });
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status' => SubscriptionStatus::Expired,
            'active_business_id' => null,
            'starts_at' => now()->subYear(),
            'ends_at' => now()->subDay(),
        ]);
    }
}
