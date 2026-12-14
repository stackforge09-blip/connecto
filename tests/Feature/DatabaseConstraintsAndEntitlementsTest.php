<?php

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\Subscription;
use App\Services\SubscriptionEntitlementService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('business can have multiple historical subscriptions but only one active entitlement at database level', function () {
    $business = Business::factory()->create();
    $freePlan = MembershipPlan::factory()->free()->create();

    Subscription::factory()->expired()->create([
        'business_id' => $business->id,
        'membership_plan_id' => $freePlan->id,
    ]);

    Subscription::factory()->create([
        'business_id' => $business->id,
        'membership_plan_id' => $freePlan->id,
        'status' => SubscriptionStatus::Cancelled,
        'active_business_id' => null,
    ]);

    Subscription::factory()->activeFree()->create([
        'business_id' => $business->id,
        'membership_plan_id' => $freePlan->id,
    ]);

    expect($business->subscriptions()->count())->toBe(3);

    expect(fn () => DB::table('subscriptions')->insert([
        'business_id' => $business->id,
        'membership_plan_id' => $freePlan->id,
        'status' => 'active',
        'active_business_id' => $business->id,
        'amount_paise' => 0,
        'currency' => 'INR',
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('paid subscription cannot be activated without a verified captured payment', function () {
    $business = Business::factory()->create();
    $premiumPlan = MembershipPlan::factory()->premium()->create();

    $service = app(SubscriptionEntitlementService::class);
    $subscription = $service->createPendingPaidSubscription($business, $premiumPlan);

    expect(fn () => $subscription->forceFill([
        'status' => SubscriptionStatus::Active,
        'active_business_id' => $business->id,
    ])->save())->toThrow(DomainException::class);

    $failedPayment = Payment::factory()->failed()->create([
        'business_id' => $business->id,
        'subscription_id' => $subscription->id,
        'user_id' => $business->owner_id,
        'amount_paise' => 9900,
        'total_paise' => 9900,
    ]);

    expect(fn () => $service->activateWithVerifiedPayment($subscription, $failedPayment))
        ->toThrow(DomainException::class);

    expect($business->fresh()->hasValidPaidEntitlement())->toBeFalse()
        ->and($business->fresh()->hasFeature('microsite'))->toBeFalse();
});

test('verified captured payment activates 99 rupees per year premium entitlement and supersedes prior free entitlement', function () {
    $business = Business::factory()->create();
    MembershipPlan::factory()->free()->create();
    $premiumPlan = MembershipPlan::factory()->premium()->create();

    $service = app(SubscriptionEntitlementService::class);

    $freeSubscription = $service->activateFreePlan($business, $business->owner);
    expect($business->fresh()->hasFeature('directory_listing'))->toBeTrue()
        ->and($business->fresh()->hasFeature('microsite'))->toBeFalse()
        ->and($business->fresh()->hasValidPaidEntitlement())->toBeFalse();

    $pendingPremium = $service->createPendingPaidSubscription($business, $premiumPlan);
    expect($pendingPremium->amount_paise)->toBe(9900);

    $verifiedPayment = Payment::factory()->verifiedCaptured()->create([
        'business_id' => $business->id,
        'subscription_id' => $pendingPremium->id,
        'user_id' => $business->owner_id,
        'amount_paise' => 9900,
        'tax_paise' => 0,
        'total_paise' => 9900,
    ]);

    $activePremium = $service->activateWithVerifiedPayment($pendingPremium, $verifiedPayment, $business->owner);

    expect($activePremium->status)->toBe(SubscriptionStatus::Active)
        ->and($activePremium->active_business_id)->toBe($business->id)
        ->and($freeSubscription->fresh()->status)->toBe(SubscriptionStatus::Expired)
        ->and($freeSubscription->fresh()->active_business_id)->toBeNull()
        ->and($business->fresh()->hasValidPaidEntitlement())->toBeTrue();

    foreach (config('helpconnect.membership.paid_features') as $feature) {
        expect($business->fresh()->hasFeature($feature))->toBeTrue("Expected premium feature [{$feature}] to be enabled.");
    }

    expect(AuditLog::query()->forEvent('subscription.paid_activated')->count())->toBe(1);
});

test('unique constraints and monetary paise validation are enforced', function () {
    $business = Business::factory()->create(['slug' => 'sharma-electronics-mumbai']);

    expect(fn () => Business::factory()->create(['slug' => 'sharma-electronics-mumbai']))
        ->toThrow(QueryException::class);

    expect(fn () => MembershipPlan::factory()->create(['price_paise' => 99.50]))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => MembershipPlan::factory()->create(['price_paise' => -100]))
        ->toThrow(InvalidArgumentException::class);
});
