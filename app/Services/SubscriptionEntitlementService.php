<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class SubscriptionEntitlementService
{
    /**
     * Activate the free default entitlement for a business.
     */
    public function activateFreePlan(Business $business, ?User $actor = null): Subscription
    {
        $freePlan = MembershipPlan::query()
            ->where('code', config('helpconnect.membership.free_plan_code', MembershipPlan::FREE_CODE))
            ->firstOrFail();

        if ($freePlan->is_paid) {
            throw new DomainException('Configured free plan cannot require payment.');
        }

        return DB::transaction(function () use ($business, $freePlan, $actor) {
            $this->expireCurrentEntitlement($business, 'Switched to Free Listing plan', $actor);

            $subscription = Subscription::create([
                'business_id' => $business->id,
                'membership_plan_id' => $freePlan->id,
                'status' => SubscriptionStatus::Active,
                'active_business_id' => $business->id,
                'amount_paise' => 0,
                'currency' => $freePlan->currency,
                'starts_at' => now(),
                'ends_at' => null,
                'activated_at' => now(),
            ]);

            AuditLog::record('subscription.free_activated', $subscription, $actor, null, [
                'business_id' => $business->id,
                'plan_code' => $freePlan->code,
            ]);

            return $subscription;
        });
    }

    /**
     * Create a pending paid subscription awaiting verified payment.
     */
    public function createPendingPaidSubscription(Business $business, MembershipPlan $plan): Subscription
    {
        if (! $plan->is_paid) {
            throw new DomainException('Use activateFreePlan() for free membership plans.');
        }

        return Subscription::create([
            'business_id' => $business->id,
            'membership_plan_id' => $plan->id,
            'status' => SubscriptionStatus::Pending,
            'active_business_id' => null,
            'amount_paise' => $plan->price_paise,
            'currency' => $plan->currency,
        ]);
    }

    /**
     * Verify a payment and atomically grant the business's single active entitlement.
     */
    public function activateWithVerifiedPayment(
        Subscription $subscription,
        Payment $payment,
        ?User $actor = null
    ): Subscription {
        if ($payment->subscription_id !== $subscription->id || $payment->business_id !== $subscription->business_id) {
            throw new DomainException('Payment does not match the target subscription and business.');
        }

        if (! $payment->isVerifiedSuccess()) {
            throw new DomainException('Cannot activate paid subscription without a verified captured payment.');
        }

        if ((int) $payment->total_paise < (int) $subscription->amount_paise) {
            throw new DomainException('Verified payment amount is less than the subscription price.');
        }

        return DB::transaction(function () use ($subscription, $payment, $actor) {
            $business = $subscription->business()->lockForUpdate()->firstOrFail();
            $plan = $subscription->membershipPlan()->firstOrFail();

            $this->expireCurrentEntitlement($business, 'Upgraded to '.$plan->name, $actor, $subscription->id);

            $startsAt = now();
            $endsAt = $plan->duration_days ? $startsAt->copy()->addDays($plan->duration_days) : null;

            $subscription->forceFill([
                'status' => SubscriptionStatus::Active,
                'active_business_id' => $business->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'activated_at' => $startsAt,
            ])->save();

            AuditLog::record('subscription.paid_activated', $subscription, $actor, null, [
                'business_id' => $business->id,
                'payment_id' => $payment->id,
                'amount_paise' => $payment->total_paise,
                'ends_at' => $endsAt?->toIso8601String(),
            ]);

            return $subscription->fresh(['membershipPlan', 'payments']);
        });
    }

    /**
     * Mark a subscription as failed when payment fails.
     */
    public function markFailed(Subscription $subscription, ?Payment $payment = null, ?User $actor = null): Subscription
    {
        if ($payment && $payment->status !== PaymentStatus::Failed) {
            throw new DomainException('Payment must be in failed state to mark subscription failed.');
        }

        $subscription->forceFill([
            'status' => SubscriptionStatus::Failed,
            'active_business_id' => null,
        ])->save();

        AuditLog::record('subscription.failed', $subscription, $actor, null, [
            'payment_id' => $payment?->id,
        ]);

        return $subscription;
    }

    public function revokeForRefund(Payment $payment, ?User $actor = null): void
    {
        DB::transaction(function () use ($payment, $actor) {
            $subscription = $payment->subscription()->lockForUpdate()->first();
            if (! $subscription) return;
            $subscription->forceFill([
                'status' => SubscriptionStatus::Expired,
                'active_business_id' => null,
                'ends_at' => now(),
                'cancellation_reason' => 'Razorpay refund received',
            ])->save();
            AuditLog::record('subscription.refunded', $subscription, $actor, null, ['payment_id' => $payment->id]);
        });
    }

    private function expireCurrentEntitlement(
        Business $business,
        string $reason,
        ?User $actor = null,
        ?int $exceptSubscriptionId = null
    ): void {
        $existing = Subscription::query()
            ->where('business_id', $business->id)
            ->whereNotNull('active_business_id')
            ->when($exceptSubscriptionId, fn ($q) => $q->where('id', '!=', $exceptSubscriptionId))
            ->lockForUpdate()
            ->get();

        foreach ($existing as $old) {
            $old->forceFill([
                'status' => SubscriptionStatus::Expired,
                'active_business_id' => null,
                'ends_at' => $old->ends_at && $old->ends_at->isPast() ? $old->ends_at : now(),
                'cancellation_reason' => $reason,
            ])->save();

            AuditLog::record('subscription.superseded', $old, $actor);
        }
    }
}
