<?php

namespace App\Http\Controllers\Public;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Services\RazorpayService;
use App\Services\SubscriptionEntitlementService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, RazorpayService $razorpay, SubscriptionEntitlementService $entitlements): Response
    {
        $raw = $request->getContent();
        if (! $razorpay->webhookSignatureValid($raw, (string) $request->header('X-Razorpay-Signature'))) return response('Invalid signature', 401);
        $payload = json_decode($raw, true);
        if (! is_array($payload)) return response('Invalid payload', 400);
        $eventId = (string) ($request->header('X-Razorpay-Event-Id') ?: hash('sha256', $raw));
        $event = PaymentWebhookEvent::firstOrCreate(['event_id' => $eventId], ['gateway' => 'razorpay', 'event_type' => (string) ($payload['event'] ?? 'unknown'), 'payload' => $payload]);
        if ($event->status === 'processed') return response('ok', 200);
        try {
            DB::transaction(function () use ($payload, $entitlements) {
                $this->handlePayment($payload, $entitlements);
                $this->handleSubscription($payload);
            });
            $event->forceFill(['status' => 'processed', 'processed_at' => now(), 'processing_error' => null])->save();
        } catch (DomainException|\Throwable $e) {
            $event->forceFill(['status' => 'failed', 'processing_error' => $e->getMessage()])->save();
            return response('Webhook processing failed', 422);
        }
        return response('ok', 200);
    }

    private function handlePayment(array $payload, SubscriptionEntitlementService $entitlements): void
    {
        $eventName = (string) ($payload['event'] ?? '');
        $entity = $eventName === 'refund.processed' ? data_get($payload, 'payload.refund.entity', []) : data_get($payload, 'payload.payment.entity', []);
        $orderId = $entity['order_id'] ?? null;
        $paymentId = $eventName === 'refund.processed' ? ($entity['payment_id'] ?? null) : ($entity['id'] ?? null);
        if (! $orderId && ! $paymentId) return;
        $payment = Payment::query()->where('gateway_order_id', $orderId)->orWhere('gateway_payment_id', $paymentId)->lockForUpdate()->first();
        if (! $payment) return;
        $event = (string) ($payload['event'] ?? '');
        if (str_ends_with($event, '.captured') || str_ends_with($event, '.authorized')) {
            $razorpay = app(RazorpayService::class);
            $razorpay->assertPaymentMatches($payment, $entity, $orderId, $paymentId);
            $verified = $razorpay->markCaptured($payment, $entity);
            if ($verified->status === PaymentStatus::Captured) $entitlements->activateWithVerifiedPayment($payment->subscription()->firstOrFail(), $verified);
        } elseif (str_ends_with($event, '.failed')) {
            $payment->forceFill(['gateway_payment_id' => $paymentId, 'status' => PaymentStatus::Failed, 'failure_code' => data_get($entity, 'error_code'), 'failure_reason' => data_get($entity, 'error_description'), 'gateway_payload' => $entity])->save();
            $entitlements->markFailed($payment->subscription()->firstOrFail(), $payment);
        } elseif ($event === 'refund.processed') {
            $payment->forceFill(['status' => PaymentStatus::Refunded, 'gateway_payload' => $entity])->save();
            $entitlements->revokeForRefund($payment);
        }
    }

    private function handleSubscription(array $payload): void
    {
        $entity = data_get($payload, 'payload.subscription.entity', []);
        $id = $entity['id'] ?? null;
        if (! $id) return;
        $subscription = \App\Models\Subscription::where('gateway_subscription_id', $id)->first();
        if (! $subscription) return;
        $subscription->forceFill(['metadata' => array_merge($subscription->metadata ?? [], ['last_razorpay_event' => $payload['event'] ?? null, 'gateway_subscription' => $entity])])->save();
        if (in_array($payload['event'] ?? '', ['subscription.cancelled', 'subscription.completed'], true)) $subscription->forceFill(['status' => SubscriptionStatus::Cancelled, 'active_business_id' => null, 'cancelled_at' => now()])->save();
    }
}
