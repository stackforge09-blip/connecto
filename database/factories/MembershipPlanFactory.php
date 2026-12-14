<?php

namespace Database\Factories;

use App\Models\MembershipPlan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MembershipPlan>
 */
class MembershipPlanFactory extends Factory
{
    public function definition(): array
    {
        $code = 'plan_'.Str::lower(fake()->unique()->lexify('??????'));

        return [
            'code' => $code,
            'name' => Str::title(str_replace('_', ' ', $code)),
            'slug' => Str::slug($code),
            'description' => fake()->sentence(),
            'price_paise' => 0,
            'currency' => 'INR',
            'billing_cycle' => 'lifetime',
            'duration_days' => null,
            'features' => config('helpconnect.membership.plans.free.features'),
            'is_paid' => false,
            'is_default' => false,
            'is_active' => true,
            'sort_order' => 1,
        ];
    }

    public function free(): static
    {
        $plan = config('helpconnect.membership.plans.free');

        return $this->state(fn () => [
            'code' => $plan['code'],
            'name' => $plan['name'],
            'slug' => $plan['slug'],
            'description' => $plan['description'],
            'price_paise' => $plan['price_paise'],
            'currency' => $plan['currency'],
            'billing_cycle' => $plan['billing_cycle'],
            'duration_days' => $plan['duration_days'],
            'features' => $plan['features'],
            'is_paid' => false,
            'is_default' => true,
            'is_active' => true,
            'sort_order' => $plan['sort_order'],
        ]);
    }

    public function premium(): static
    {
        $plan = config('helpconnect.membership.plans.premium_annual');

        return $this->state(fn () => [
            'code' => $plan['code'],
            'name' => $plan['name'],
            'slug' => $plan['slug'],
            'description' => $plan['description'],
            'price_paise' => $plan['price_paise'],
            'currency' => $plan['currency'],
            'billing_cycle' => $plan['billing_cycle'],
            'duration_days' => $plan['duration_days'],
            'features' => $plan['features'],
            'is_paid' => true,
            'is_default' => false,
            'is_active' => true,
            'sort_order' => $plan['sort_order'],
        ]);
    }
}
