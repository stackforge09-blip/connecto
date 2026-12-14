# Razorpay test-mode setup

This project uses Razorpay Standard Checkout with a server-created one-time order for the Premium Annual plan. The configured amount is ₹99/year (`9900` paise, `INR`). Razorpay secrets are read only from the server environment and are never sent to Blade or JavaScript.

## 1. Create test credentials

1. Sign in to the Razorpay Dashboard and switch to **Test Mode**.
2. Open **Account & Settings → API Keys** and generate a test key pair.
3. Put the values in the local `.env` file (never commit them):

```dotenv
RAZORPAY_KEY_ID=rzp_test_your_key_id
RAZORPAY_KEY_SECRET=your_test_key_secret
RAZORPAY_WEBHOOK_SECRET=use-a-long-random-webhook-secret
RAZORPAY_RECURRING_ENABLED=false
```

The browser receives only `RAZORPAY_KEY_ID` through the checkout page. `RAZORPAY_KEY_SECRET` and `RAZORPAY_WEBHOOK_SECRET` stay server-side.

After changing environment values, clear cached configuration:

```bash
php artisan config:clear
php artisan migrate
```

## 2. Configure the webhook

The endpoint is:

```text
https://your-domain.example/razorpay/webhook
```

For local testing, expose the Laravel server through a tunnel such as ngrok or Cloudflare Tunnel and use the HTTPS tunnel URL. In Razorpay Test Mode, create a webhook using the exact value of `RAZORPAY_WEBHOOK_SECRET` and enable:

- `payment.authorized`
- `payment.captured`
- `payment.failed`
- `refund.processed`
- `subscription.activated`
- `subscription.charged`
- `subscription.cancelled`
- `subscription.completed`

The application verifies `X-Razorpay-Signature` against the raw request body before parsing it. It records `X-Razorpay-Event-Id` in `payment_webhook_events`; repeated deliveries are acknowledged without re-processing.

## 3. Checkout flow

1. A pending paid subscription and pending payment are created for the business.
2. The server creates a Razorpay order for the stored payment amount.
3. Bootstrap/Blade opens Razorpay Checkout with the public key and server-created order ID.
4. The callback posts `razorpay_order_id`, `razorpay_payment_id`, and `razorpay_signature` back to Laravel.
5. Laravel verifies `HMAC-SHA256(order_id|payment_id, RAZORPAY_KEY_SECRET)`, fetches the Razorpay payment, and validates order ID, payment ID, amount, currency, and captured/authorized status.
6. Premium entitlement activation occurs only after the stored payment is captured and verified inside a database transaction.

The webhook is the durable reconciliation path. The callback is only an immediate user experience path; frontend callback data never activates a subscription by itself.

## 4. Test-mode scenarios

Use Razorpay’s test payment instruments in Checkout and verify:

- successful capture activates the Premium subscription for 365 days;
- invalid callback or webhook signatures do not change payment or entitlement state;
- a repeated webhook event creates one event row and one entitlement activation;
- failed payment marks both payment and pending subscription failed;
- a processed refund marks the payment refunded and expires the entitlement;
- a pending/expired entitlement does not expose paid features;
- **List → membership renewal** creates a new pending annual payment as the manual renewal fallback.

The automated coverage is in [RazorpayIntegrationTest.php](tests/Feature/RazorpayIntegrationTest.php). Run it with:

```bash
php artisan test tests/Feature/RazorpayIntegrationTest.php
```

## 5. Recurring billing policy

One-time annual checkout is the default and is safe for all supported payment methods. Recurring Razorpay subscriptions are intentionally disabled by default because mandate/payment-method support and account approval must be confirmed in Razorpay first. If Razorpay recurring billing is approved, set `RAZORPAY_RECURRING_ENABLED=true`, store the Razorpay subscription ID in `subscriptions.gateway_subscription_id`, and use the existing subscription webhook lifecycle handling. Manual renewal remains available regardless of recurring approval.
