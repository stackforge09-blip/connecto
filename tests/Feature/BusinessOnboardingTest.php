<?php

namespace Tests\Feature;

use App\Enums\BusinessOnboardingStatus;
use App\Enums\BusinessStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Business;
use App\Models\BusinessOnboarding;
use App\Models\Category;
use App\Models\City;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private function setupOwner(): array
    {
        $owner = User::factory()->businessOwner()->create();
        $category = Category::factory()->create();
        $state = State::factory()->create();
        $city = City::factory()->create(['state_id' => $state->id]);
        $this->seed(\Database\Seeders\MembershipPlanSeeder::class);
        return [$owner, $category, $state, $city];
    }

    private function completeFree($owner, $category, $state, $city): BusinessOnboarding
    {
        $this->actingAs($owner)->get(route('business.onboarding.start'));
        $draft = BusinessOnboarding::latest('id')->firstOrFail();
        $this->actingAs($owner)->post(route('business.onboarding.save', [$draft, 1]), ['owner_name' => $owner->name, 'owner_email' => $owner->email, 'owner_phone' => '9876543210']);
        $this->actingAs($owner)->post(route('business.onboarding.save', [$draft, 2]), ['name' => 'Trusted Test Business', 'description' => 'A verified local business serving customers with dependable products and helpful service.']);
        $this->actingAs($owner)->post(route('business.onboarding.save', [$draft, 3]), ['primary_category_id' => $category->id]);
        $this->actingAs($owner)->post(route('business.onboarding.save', [$draft, 4]), ['state_id' => $state->id, 'city_id' => $city->id, 'pincode' => '400001', 'address_line_1' => '1 Market Road']);
        $this->actingAs($owner)->post(route('business.onboarding.save', [$draft, 5]), ['primary_phone' => '9876543210']);
        $this->actingAs($owner)->post(route('business.onboarding.save', [$draft, 6]), ['plan_code' => 'free']);
        $this->actingAs($owner)->post(route('business.onboarding.submit', $draft));
        return $draft->fresh();
    }

    public function test_interrupted_onboarding_is_saved_and_protected(): void
    {
        [$owner, $category] = $this->setupOwner();
        $this->actingAs($owner)->get(route('business.onboarding.start'));
        $draft = BusinessOnboarding::firstOrFail();
        $this->actingAs($owner)->post(route('business.onboarding.save', [$draft, 2]), ['name' => 'Saved Business', 'description' => 'A saved business description with enough detail for validation.'])->assertRedirect();
        $this->assertSame('Saved Business', $draft->fresh()->payload['name']);
        $other = User::factory()->businessOwner()->create();
        $this->actingAs($other)->get(route('business.onboarding.step', [$draft, 2]))->assertForbidden();
    }

    public function test_free_registration_is_pending_verification_with_active_free_entitlement(): void
    {
        [$owner, $category, $state, $city] = $this->setupOwner();
        $onboarding = $this->completeFree($owner, $category, $state, $city);
        $business = $onboarding->business;
        $this->assertSame(BusinessOnboardingStatus::PendingVerification, $onboarding->status);
        $this->assertSame(BusinessStatus::PendingReview, $business->status);
        $this->assertSame(SubscriptionStatus::Active, $business->subscriptions()->first()->status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_duplicate_signals_are_recorded_without_merging_businesses(): void
    {
        [$owner, $category, $state, $city] = $this->setupOwner();
        $first = $this->completeFree($owner, $category, $state, $city);
        $second = $this->completeFree($owner, $category, $state, $city);
        $this->assertNotSame($first->business_id, $second->business_id);
        $this->assertNotEmpty($second->duplicate_signals);
        $this->assertDatabaseCount('businesses', 2);
    }

    public function test_premium_registration_stays_pending_until_verified_payment(): void
    {
        [$owner, $category, $state, $city] = $this->setupOwner();
        $this->actingAs($owner)->get(route('business.onboarding.start'));
        $draft = BusinessOnboarding::firstOrFail();
        foreach ([[1, ['owner_name' => $owner->name, 'owner_email' => $owner->email, 'owner_phone' => '9876543210']], [2, ['name' => 'Premium Test Business', 'description' => 'A premium local business description that is long enough for validation.']], [3, ['primary_category_id' => $category->id]], [4, ['state_id' => $state->id, 'city_id' => $city->id, 'pincode' => '400001', 'address_line_1' => '2 Market Road']], [5, ['primary_phone' => '9123456789']], [6, ['plan_code' => 'premium_annual']]] as [$step, $data]) { $this->actingAs($owner)->post(route('business.onboarding.save', [$draft, $step]), $data); }
        $this->actingAs($owner)->post(route('business.onboarding.submit', $draft));
        $subscription = $draft->fresh()->business->subscriptions()->first();
        $this->assertSame(SubscriptionStatus::Pending, $subscription->status);
        $this->assertFalse($draft->fresh()->business->hasValidPaidEntitlement());
        $this->assertSame(PaymentStatus::Pending, $subscription->payments()->first()->status);
    }
}
