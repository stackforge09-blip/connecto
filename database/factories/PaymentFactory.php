<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'subscription_id' => function (array $attributes) {
                return Subscription::factory()->create(['business_id' => $attributes['business_id']])->id;
            },
            'user_id' => User::factory()->businessOwner(),
            'gateway' => 'razorpay',
            'gateway_order_id' => 'order_'.Str::random(14),
            'gateway_payment_id' => 'pay_'.Str::random(14),
            'gateway_signature' => hash('sha256', Str::random(24)),
            'idempotency_key' => (string) Str::uuid(),
            'amount_paise' => 9900,
            'tax_paise' => 0,
            'total_paise' => 9900,
            'currency' => 'INR',
            'status' => PaymentStatus::Pending,
            'payment_method' => 'upi',
            'upi_vpa' => 'merchant@upi',
            'is_verified' => false,
            'verified_at' => null,
            'paid_at' => null,
            'failure_code' => null,
            'failure_reason' => null,
            'gateway_payload' => ['source' => 'factory'],
        ];
    }

    public function verifiedCaptured(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Captured,
            'is_verified' => true,
            'verified_at' => now(),
            'paid_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Failed,
            'is_verified' => false,
            'verified_at' => null,
            'paid_at' => null,
            'failure_code' => 'PAYMENT_FAILED',
            'failure_reason' => 'UPI transaction declined by issuer bank.',
        ]);
    }
}
