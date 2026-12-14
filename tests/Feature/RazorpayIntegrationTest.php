<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Business;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\Subscription;
use App\Services\RazorpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RazorpayIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['razorpay.key_id' => 'rzp_test_key', 'razorpay.key_secret' => 'test-secret', 'razorpay.webhook_secret' => 'webhook-secret']);
    }

    private function pendingPayment(): Payment
    {
        $business = Business::factory()->create();
        $plan = MembershipPlan::factory()->premium()->create();
        $subscription = Subscription::factory()->create(['business_id' => $business->id, 'membership_plan_id' => $plan->id, 'amount_paise' => 9900, 'currency' => 'INR']);
        return Payment::factory()->create(['business_id' => $business->id, 'subscription_id' => $subscription->id, 'user_id' => $business->owner_id, 'gateway_order_id' => 'order_test_123', 'gateway_payment_id' => null, 'idempotency_key' => 'test-'.$subscription->id]);
    }

    public function test_invalid_webhook_signature_is_rejected_before_persistence(): void
    {
        $this->postJson(route('razorpay.webhook'), ['event' => 'payment.captured'], ['X-Razorpay-Signature' => 'bad'])->assertUnauthorized();
        $this->assertDatabaseCount('payment_webhook_events', 0);
    }

    public function test_captured_webhook_is_idempotent_and_activates_premium_once(): void
    {
        $payment = $this->pendingPayment();
        $payload = ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_test_123', 'order_id' => 'order_test_123', 'amount' => 9900, 'currency' => 'INR', 'status' => 'captured', 'method' => 'upi']]]];
        $raw = json_encode($payload);
        $headers = ['X-Razorpay-Signature' => hash_hmac('sha256', $raw, 'webhook-secret'), 'X-Razorpay-Event-Id' => 'evt_test_123'];
        $this->call('POST', route('razorpay.webhook'), [], [], [], ['CONTENT_TYPE' => 'application/json'] + array_combine(array_map(fn ($key) => 'HTTP_'.strtoupper(str_replace('-', '_', $key)), array_keys($headers)), array_values($headers)), $raw)->assertOk();
        $this->call('POST', route('razorpay.webhook'), [], [], [], ['CONTENT_TYPE' => 'application/json'] + array_combine(array_map(fn ($key) => 'HTTP_'.strtoupper(str_replace('-', '_', $key)), array_keys($headers)), array_values($headers)), $raw)->assertOk();
        $this->assertDatabaseHas('payment_webhook_events', ['event_id' => 'evt_test_123', 'status' => 'processed']);
        $this->assertSame(SubscriptionStatus::Active, $payment->fresh()->subscription->status);
        $this->assertSame(PaymentStatus::Captured, $payment->fresh()->status);
        $this->assertDatabaseCount('payment_webhook_events', 1);
    }

    public function test_checkout_signature_verification_requires_matching_remote_order_amount_and_status(): void
    {
        $payment = $this->pendingPayment();
        Http::fake(['https://api.razorpay.com/v1/payments/pay_test_123' => Http::response(['id' => 'pay_test_123', 'order_id' => 'order_test_123', 'amount' => 9900, 'currency' => 'INR', 'status' => 'captured'], 200)]);
        $signature = hash_hmac('sha256', 'order_test_123|pay_test_123', 'test-secret');
        $verified = app(RazorpayService::class)->verifyCheckoutSignature($payment, 'order_test_123', 'pay_test_123', $signature);
        $this->assertSame(PaymentStatus::Captured, $verified->status);
        $this->assertTrue($verified->is_verified);
    }

    public function test_failed_webhook_marks_payment_and_subscription_failed(): void
    {
        $payment = $this->pendingPayment();
        $payload = ['event' => 'payment.failed', 'payload' => ['payment' => ['entity' => ['id' => 'pay_failed', 'order_id' => 'order_test_123', 'error_code' => 'BAD_REQUEST_ERROR', 'error_description' => 'Declined']]]];
        $raw = json_encode($payload);
        $headers = ['X-Razorpay-Signature' => hash_hmac('sha256', $raw, 'webhook-secret'), 'X-Razorpay-Event-Id' => 'evt_failed'];
        $this->call('POST', route('razorpay.webhook'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $headers['X-Razorpay-Signature'], 'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_failed'], $raw)->assertOk();
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(SubscriptionStatus::Failed, $payment->fresh()->subscription->status);
    }

    public function test_refund_webhook_revokes_the_active_entitlement(): void
    {
        $payment = $this->pendingPayment();
        $payment->forceFill(['gateway_payment_id' => 'pay_captured', 'status' => PaymentStatus::Captured, 'is_verified' => true, 'verified_at' => now(), 'paid_at' => now()])->save();
        app(\App\Services\SubscriptionEntitlementService::class)->activateWithVerifiedPayment($payment->subscription, $payment);
        $payload = ['event' => 'refund.processed', 'payload' => ['refund' => ['entity' => ['id' => 'rfnd_test', 'payment_id' => 'pay_captured', 'status' => 'processed']]]];
        $raw = json_encode($payload);
        $this->call('POST', route('razorpay.webhook'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $raw, 'webhook-secret'), 'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_refund'], $raw)->assertOk();
        $this->assertSame(PaymentStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(SubscriptionStatus::Expired, $payment->fresh()->subscription->status);
    }
}
