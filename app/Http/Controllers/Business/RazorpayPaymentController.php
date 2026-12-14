<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Business;
use App\Models\MembershipPlan;
use App\Services\RazorpayService;
use App\Services\SubscriptionEntitlementService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RazorpayPaymentController extends Controller
{
    public function createManualRenewal(Request $request, Business $business, SubscriptionEntitlementService $entitlements): RedirectResponse
    {
        abort_unless((int) $business->owner_id === (int) $request->user()->id, 403);
        $plan = MembershipPlan::query()->where('code', MembershipPlan::PREMIUM_ANNUAL_CODE)->active()->firstOrFail();
        $subscription = $entitlements->createPendingPaidSubscription($business, $plan);
        $payment = Payment::create(['business_id' => $business->id, 'subscription_id' => $subscription->id, 'user_id' => $request->user()->id, 'gateway' => 'razorpay', 'idempotency_key' => 'renewal-'.$subscription->id, 'amount_paise' => $plan->price_paise, 'total_paise' => $plan->price_paise, 'currency' => $plan->currency, 'status' => 'pending']);
        return redirect()->route('business.payments.checkout', $payment);
    }

    public function checkout(Request $request, Payment $payment): View
    {
        $this->own($request, $payment);
        abort_unless($payment->status->value === 'pending', 403, 'This payment is no longer pending.');
        return view('business.payments.razorpay', compact('payment'));
    }

    public function createOrder(Request $request, Payment $payment, RazorpayService $razorpay): JsonResponse
    {
        $this->own($request, $payment);
        abort_unless($payment->status->value === 'pending', 422, 'This payment is no longer pending.');
        if ($payment->gateway_order_id) return response()->json(['id' => $payment->gateway_order_id, 'amount' => (int) $payment->total_paise, 'currency' => $payment->currency]);
        $order = $razorpay->createOrder($payment->subscription()->with('membershipPlan')->firstOrFail(), $request->user());
        $payment->forceFill(['gateway' => 'razorpay', 'gateway_order_id' => $order['id'], 'gateway_payload' => $order])->save();
        return response()->json(['id' => $order['id'], 'amount' => (int) $payment->total_paise, 'currency' => $payment->currency]);
    }

    public function verify(Request $request, Payment $payment, RazorpayService $razorpay, SubscriptionEntitlementService $entitlements): RedirectResponse
    {
        $this->own($request, $payment);
        $data = $request->validate(['razorpay_order_id' => ['required', 'string', 'max:120'], 'razorpay_payment_id' => ['required', 'string', 'max:120'], 'razorpay_signature' => ['required', 'string', 'size:64']]);
        try {
            DB::transaction(function () use ($payment, $data, $razorpay, $entitlements, $request) {
                $payment->refresh();
                $verified = $razorpay->verifyCheckoutSignature($payment, $data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature']);
                $entitlements->activateWithVerifiedPayment($payment->subscription()->firstOrFail(), $verified, $request->user());
            });
        } catch (DomainException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }
        return redirect()->route('business.listings.show', $payment->business_id)->with('status', 'Premium payment verified and features activated.');
    }

    private function own(Request $request, Payment $payment): void { abort_unless((int) $payment->user_id === (int) $request->user()->id || (int) $payment->business?->owner_id === (int) $request->user()->id, 403); }
}
