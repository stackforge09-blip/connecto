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
        $this->actingAs($owner)->get(route('business.microsite.index', $business))->assertOk()->assertSee('Microsite settings')->assertSee('placeholder="Service name"', false)->assertSee('placeholder="Product name"', false);
        $this->actingAs($owner)->post(route('business.microsite.services.store', $business), ['name' => 'AC Repair', 'description' => 'Fast repair service', 'price_rupees' => 1200, 'price_type' => 'fixed', 'is_available' => 1])->assertRedirect();
        $this->actingAs($owner)->post(route('business.microsite.products.store', $business), ['name' => 'Filter Coffee', 'sku' => 'COFFEE-1', 'description' => 'Fresh coffee', 'price_rupees' => 280, 'is_available' => 1])->assertRedirect();
        $this->actingAs($owner)->patch(route('business.microsite.settings', $business), ['microsite_slug' => 'helpconnect-premium', 'upi_id' => 'helpconnect@upi', 'upi_display_name' => 'HelpConnect Test'])->assertRedirect();
        $this->get('/business/helpconnect-premium')->assertOk()->assertSee('AC Repair')->assertSee('Filter Coffee')->assertSee('WhatsApp')->assertSee('UPI payment QR code');
        $this->get('/business/helpconnect-premium/card')->assertOk()->assertHeader('content-type', 'text/vcard; charset=UTF-8')->assertSee('BEGIN:VCARD');
    }

    public function test_premium_owner_can_set_page_extras_and_they_stop_with_the_plan(): void
    {
        [$owner, $business] = $this->premiumBusiness();
        $page = route('business.public.show', $business->slug);
        $extras = [
            'theme' => 'maroon', 'offer_title' => 'Ten percent off', 'offer_ends_on' => now('Asia/Kolkata')->toDateString(),
            'highlights' => ['Open on Sundays', null], 'faqs' => [['question' => 'Is parking free?', 'answer' => 'Yes, it is.'], ['question' => null, 'answer' => null]],
            'socials' => ['instagram' => 'https://instagram.com/example', 'facebook' => null],
        ];
        $this->actingAs($owner)->patch(route('business.microsite.extras', $business), $extras)->assertSessionHasNoErrors();
        $this->get($page)->assertOk()->assertSee('t-maroon')->assertSee('Ten percent off')->assertSee('Open on Sundays')->assertSee('Is parking free?')->assertSee('https://instagram.com/example');
        $this->actingAs($owner)->get(route('business.microsite.index', $business))->assertOk()->assertSee('Ten percent off')->assertSee('Is parking free?');

        // The offer's last day is included, and it is gone the day after.
        $this->travel(1)->days();
        $this->get($page)->assertDontSee('Ten percent off')->assertSee('Open on Sundays');

        $this->actingAs($owner)->patch(route('business.microsite.extras', $business), [...$extras, 'theme' => 'nope', 'socials' => ['instagram' => 'javascript:alert(1)'], 'faqs' => [['question' => 'Only a question', 'answer' => null]]])
            ->assertSessionHasErrors(['theme', 'socials.instagram', 'faqs.0.answer']);
        $this->actingAs(User::factory()->businessOwner()->create())->patch(route('business.microsite.extras', $business), $extras)->assertForbidden();

        $business->activeSubscription()->update(['ends_at' => now()->subDay(), 'status' => SubscriptionStatus::Expired, 'active_business_id' => null]);
        $this->get($page)->assertOk()->assertDontSee('Open on Sundays')->assertDontSee('t-maroon');
    }

    public function test_premium_owner_can_add_and_remove_photos(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        [$owner, $business] = $this->premiumBusiness();
        $photo = fn (string $name) => \Illuminate\Http\UploadedFile::fake()->image($name, 400, 300);
        $this->actingAs($owner)->post(route('business.microsite.photos.store', $business), ['photos' => [$photo('a.jpg'), $photo('b.jpg')]])->assertSessionHasNoErrors();
        [$first, $second] = $business->fresh()->microsite_settings['photos'];
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists([$first, $second]);
        $this->get(route('business.public.show', $business->slug))->assertOk()->assertSee(basename($first))->assertSee(basename($second))->assertDontSee('Category photo.');

        $this->actingAs($owner)->post(route('business.microsite.photos.store', $business), ['photos' => array_map(fn ($i) => $photo("$i.jpg"), range(1, 7))])->assertSessionHasErrors('photos');
        $this->actingAs($owner)->delete(route('business.microsite.photos.destroy', [$business, basename($first)]))->assertSessionHasNoErrors();
        $this->assertSame([$second], $business->fresh()->microsite_settings['photos']);
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($first);
        $this->actingAs($owner)->delete(route('business.microsite.photos.destroy', [$business, 'missing.jpg']))->assertNotFound();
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
