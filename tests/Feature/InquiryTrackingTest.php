<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SubscriptionEntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InquiryTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function premiumBusiness(): array
    {
        $owner = User::factory()->businessOwner()->create();
        $business = Business::factory()->create(['owner_id' => $owner->id]);
        $plan = MembershipPlan::factory()->premium()->create();
        $subscription = Subscription::factory()->create(['business_id' => $business->id, 'membership_plan_id' => $plan->id, 'amount_paise' => 9900]);
        $payment = Payment::factory()->create(['business_id' => $business->id, 'subscription_id' => $subscription->id, 'user_id' => $owner->id, 'status' => PaymentStatus::Captured, 'is_verified' => true, 'verified_at' => now(), 'paid_at' => now()]);
        app(SubscriptionEntitlementService::class)->activateWithVerifiedPayment($subscription, $payment);
        return [$owner, $business->fresh()];
    }

    public function test_contact_click_is_tracked_without_claiming_completion(): void
    {
        $business = Business::factory()->create(['primary_phone' => '+919876543210']);
        $response = $this->get(route('business.contact.track', [$business->slug, 'call']));

        $response->assertRedirect('tel:919876543210');
        $this->assertDatabaseHas('contact_events', ['business_id' => $business->id, 'type' => 'call']);
    }

    public function test_invalid_phone_is_rejected_and_duplicate_inquiry_is_flagged(): void
    {
        [, $business] = $this->premiumBusiness();
        $payload = ['sender_name' => 'Asha', 'sender_phone' => '12345', 'message' => 'Need a quote'];
        $this->post(route('business.inquiries.store', $business->slug), $payload)->assertSessionHasErrors('sender_phone');

        $payload['sender_phone'] = '9876543210';
        $this->post(route('business.inquiries.store', $business->slug), $payload)->assertSessionHasNoErrors();
        $this->post(route('business.inquiries.store', $business->slug), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inquiries', ['business_id' => $business->id, 'is_duplicate' => true]);
    }

    public function test_leads_are_visible_only_to_the_business_owner(): void
    {
        [$owner, $business] = $this->premiumBusiness();
        $other = User::factory()->businessOwner()->create();
        $this->post(route('business.inquiries.store', $business->slug), ['sender_name' => 'Asha', 'sender_phone' => '9876543210', 'message' => 'Need a quote']);

        $this->actingAs($owner)->get(route('business.listings.inquiries', $business))->assertOk()->assertSee('Asha');
        $this->actingAs($other)->get(route('business.listings.inquiries', $business))->assertForbidden();
    }
}
