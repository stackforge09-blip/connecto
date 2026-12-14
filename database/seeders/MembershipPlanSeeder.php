<?php

namespace Database\Seeders;

use App\Models\MembershipPlan;
use Illuminate\Database\Seeder;

class MembershipPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = config('helpconnect.membership.plans', []);

        foreach ($plans as $planData) {
            MembershipPlan::query()->updateOrCreate(
                ['code' => $planData['code']],
                [
                    'name' => $planData['name'],
                    'slug' => $planData['slug'],
                    'description' => $planData['description'],
                    'price_paise' => $planData['price_paise'],
                    'currency' => $planData['currency'],
                    'billing_cycle' => $planData['billing_cycle'],
                    'duration_days' => $planData['duration_days'],
                    'features' => $planData['features'],
                    'is_paid' => $planData['is_paid'],
                    'is_default' => $planData['is_default'],
                    'is_active' => true,
                    'sort_order' => $planData['sort_order'],
                ]
            );
        }
    }
}
