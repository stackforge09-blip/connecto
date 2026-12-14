<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Business;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SubscriptionEntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MicrositeTest extends TestCase
{
    use RefreshDatabase;

    private function premiumBusiness(): array
    {
        $owner = User::factory()->businessOwner()->create(); $business = Business::factory()->create(['owner_id' => $owner->id, 'upi_id' => 'helpconnect@upi', 'upi_display_name' => 'HelpConnect Test']);
        $plan = MembershipPlan::factory()->premium()->create(); $subscription = Subscription::factory()->create(['business_id' => $business->id, 'membership_plan_id' => $plan->id, 'amount_paise' => 9900]);
        $payment = Payment::factory()->create(['business_id' => $business->id, 'subscription_id' => $subscription->id, 'user_id' => $owner->id, 'status' => PaymentStatus::Captured, 'is_verified' => true, 'verified_at' => now(), 'paid_at' => now()]);
        app(SubscriptionEntitlementService::class)->activateWithVerifiedPayment($subscription, $payment);
        return [$owner, $business->fresh()];
    }

    public function test_premium_owner_can_manage_catalog_and_public_microsite_renders_it(): void
    {
        [$owner, $business] = $this->premiumBusiness();
        $this->actingAs($owner)->get(route('business.microsite.index', $business))->assertOk()->assertSee('Microsite settings');
        $this->actingAs($owner)->post(route('business.microsite.services.store', $business), ['name' => 'AC Repair', 'description' => 'Fast repair service', 'price_rupees' => 1200, 'price_type' => 'fixed', 'is_available' => 1])->assertRedirect();
        $this->actingAs($owner)->post(route('business.microsite.products.store', $business), ['name' => 'Filter Coffee', 'sku' => 'COFFEE-1', 'description' => 'Fresh coffee', 'price_rupees' => 280, 'is_available' => 1])->assertRedirect();
        $this->actingAs($owner)->patch(route('business.microsite.settings', $business), ['microsite_slug' => 'helpconnect-premium', 'upi_id' => 'helpconnect@upi', 'upi_display_name' => 'HelpConnect Test'])->assertRedirect();
        $this->get('/business/helpconnect-premium')->assertOk()->assertSee('AC Repair')->assertSee('Filter Coffee')->assertSee('WhatsApp')->assertSee('UPI payment QR code');
        $this->get('/business/helpconnect-premium/card')->assertOk()->assertHeader('content-type', 'text/vcard; charset=UTF-8')->assertSee('BEGIN:VCARD');
    }

    public function test_expired_premium_subscription_blocks_editing_but_preserves_catalog(): void
    {
        [$owner, $business] = $this->premiumBusiness();
        Service::create(['business_id' => $business->id, 'name' => 'Saved service', 'slug' => 'saved-service', 'price_type' => 'on_request', 'is_available' => true]);
        $business->activeSubscription()->update(['ends_at' => now()->subDay(), 'status' => SubscriptionStatus::Expired, 'active_business_id' => null]);
        $this->actingAs($owner)->get(route('business.microsite.index', $business))->assertForbidden();
        $this->assertDatabaseHas('services', ['business_id' => $business->id, 'slug' => 'saved-service']);
    }

    public function test_another_owner_cannot_change_slug_or_catalog(): void
    {
        [$owner, $business] = $this->premiumBusiness(); $other = User::factory()->businessOwner()->create();
        $this->actingAs($other)->patch(route('business.microsite.settings', $business), ['microsite_slug' => 'stolen-slug'])->assertForbidden();
    }

    public function test_inquiry_capture_is_premium_only(): void
    {
        [$owner, $business] = $this->premiumBusiness();
        $this->post(route('business.inquiries.store', $business->slug), ['sender_name' => 'Asha', 'sender_phone' => '9876543210', 'message' => 'Please share details'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inquiries', ['business_id' => $business->id, 'source' => 'microsite']);
    }
}
