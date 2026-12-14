<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use DomainException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class RazorpayService
{
    public function createOrder(Subscription $subscription, User $user): array
    {
        $this->assertConfigured();
        if (! $subscription->membershipPlan?->is_paid || $subscription->status->value !== 'pending') {
            throw new DomainException('Only pending paid subscriptions can create a Razorpay order.');
        }

        $receipt = 'hc_sub_'.$subscription->id;
        $response = $this->client()->post('/orders', [
            'amount' => (int) $subscription->amount_paise,
            'currency' => $subscription->currency,
            'receipt' => $receipt,
            'notes' => ['subscription_id' => (string) $subscription->id, 'business_id' => (string) $subscription->business_id, 'user_id' => (string) $user->id],
        ]);
        $this->ensureSuccessful($response, 'Unable to create Razorpay order.');
        return $response->json();
    }

    public function verifyCheckoutSignature(Payment $payment, string $orderId, string $paymentId, string $signature): Payment
    {
        $this->assertConfigured();
        if (! hash_equals((string) $payment->gateway_order_id, $orderId)) {
            throw new DomainException('Razorpay order does not match the pending payment.');
        }
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string) config('razorpay.key_secret'));
        if (! hash_equals($expected, $signature)) throw new DomainException('Invalid Razorpay payment signature.');

        $remote = $this->fetchPayment($paymentId);
        $this->assertPaymentMatches($payment, $remote, $orderId, $paymentId);
        return $this->markCaptured($payment, $remote, $signature);
    }

    public function fetchPayment(string $paymentId): array
    {
        $this->assertConfigured();
        $response = $this->client()->get('/payments/'.rawurlencode($paymentId));
        $this->ensureSuccessful($response, 'Unable to reconcile Razorpay payment.');
        return $response->json();
    }

    public function markCaptured(Payment $payment, array $remote, ?string $signature = null): Payment
    {
        $payment->forceFill([
            'gateway_payment_id' => $remote['id'] ?? $payment->gateway_payment_id,
            'gateway_signature' => $signature ?? $payment->gateway_signature,
            'status' => ($remote['status'] ?? null) === 'captured' ? PaymentStatus::Captured : PaymentStatus::Authorized,
            'payment_method' => $remote['method'] ?? $payment->payment_method,
            'is_verified' => ($remote['status'] ?? null) === 'captured',
            'verified_at' => ($remote['status'] ?? null) === 'captured' ? now() : null,
            'paid_at' => ($remote['status'] ?? null) === 'captured' ? now() : null,
            'gateway_payload' => $remote,
        ])->save();
        return $payment->fresh();
    }

    public function webhookSignatureValid(string $rawBody, string $signature): bool
    {
        $secret = (string) config('razorpay.webhook_secret');
        return $secret !== '' && $signature !== '' && hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    public function assertPaymentMatches(Payment $payment, array $remote, string $orderId, string $paymentId): void
    {
        $amount = (int) ($remote['amount'] ?? -1);
        $currency = strtoupper((string) ($remote['currency'] ?? ''));
        if (($remote['id'] ?? null) !== $paymentId || ($remote['order_id'] ?? null) !== $orderId || $amount !== (int) $payment->total_paise || $currency !== strtoupper($payment->currency)) {
            throw new DomainException('Razorpay payment order, amount, or currency does not match the pending payment.');
        }
        if (! in_array($remote['status'] ?? null, ['captured', 'authorized'], true)) throw new DomainException('Razorpay payment is not successful.');
    }

    private function client() { return Http::withBasicAuth((string) config('razorpay.key_id'), (string) config('razorpay.key_secret'))->acceptJson()->baseUrl((string) config('razorpay.base_url'))->timeout(15); }
    private function assertConfigured(): void { if (blank(config('razorpay.key_id')) || blank(config('razorpay.key_secret'))) throw new DomainException('Razorpay is not configured.'); }
    private function ensureSuccessful(Response $response, string $message): void { if ($response->failed()) throw new DomainException($message); }
}
