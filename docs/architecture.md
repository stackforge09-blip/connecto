# HelpConnect — Architecture Documentation

## 1. Stack & Architectural Principles
- **Backend**: Laravel 12 (`PHP 8.2+`), Eloquent ORM, backed PHP Enums (`app/Enums/`), custom attribute casts (`app/Casts/`), domain services (`app/Services/`).
- **Database**: MySQL / MariaDB (`helpconnect`), InnoDB engine, strict foreign key dependency order, composite & FULLTEXT indexing.
- **Presentation**: Blade templates (`resources/views/layouts/app.blade.php`, `resources/views/welcome.blade.php`) styled with **Bootstrap 5.3** and **Bootstrap Icons**. No React, Vue, or Node.js backend services.

## 2. Configuration & Domain Utilities
- **`config/helpconnect.php`**: Central configuration for platform metadata, INR currency settings (`subunit_multiplier = 100`), Indian mobile validation regex (`/^[6-9]\d{9}$/`), membership pricing (`free => 0` paise, `premium_annual => 9900` paise for `365` days), and paid feature keys.
- **`app/Support/Money.php`**: Converts rupees to integer paise (`toPaise`) and formats paise using the Indian numbering system (`₹99`, `₹1,25,000`, `₹99.00`).
- **`app/Support/IndianPhone.php`**: Normalizes `10-digit`, `0`-prefixed, `91`-prefixed, and spaced numbers into E.164 `+91XXXXXXXXXX`, validates Indian mobile prefixes `[6-9]`, and formats for display (`+91 XXXXX XXXXX`).
- **`app/Casts/PaiseCast.php` & `app/Casts/IndianPhoneCast.php`**: Enforce integer-paise persistence (rejecting floats/negatives) and normalized `+91` phone numbers at the Eloquent model boundary.

## 3. Entitlement & Payment Integrity
1. **Monetary Storage**: All prices, taxes, and totals (`membership_plans.price_paise`, `subscriptions.amount_paise`, `payments.amount_paise/tax_paise/total_paise`, `products.price_paise`, `services.price_paise`) are stored strictly as `UNSIGNED BIGINT` integer paise.
2. **Single Active Entitlement Guarantee**:
   - `subscriptions.active_business_id` carries a unique index (`uniq_subscriptions_active_business`).
   - Only an `active` subscription sets `active_business_id = business_id`; `pending`, `expired`, `cancelled`, and `failed` rows store `NULL`.
   - A business may accumulate unlimited historical subscription records while MySQL prevents two simultaneous active entitlements.
3. **Paid Feature Gate (Defense-in-Depth)**:
   - **Write-time**: `Subscription::booted()` rejects saving a paid plan as `active` unless a `Payment` exists with `status = 'captured'`, `is_verified = true`, `verified_at IS NOT NULL`, and `total_paise >= amount_paise`.
   - **Transactional service**: `SubscriptionEntitlementService::activateWithVerifiedPayment()` locks the business row, supersedes any prior active entitlement, activates the paid subscription, and writes an `AuditLog` entry.
   - **Read-time**: `Business::hasValidPaidEntitlement()` and `Business::hasFeature()` verify both an active, non-expired entitlement window and a verified captured payment.

## 4. Verification, Moderation & Auditing
- **Verification (`business_verifications`)**: Tracks GST, Udyam Aadhaar, Shop Act, PAN, and FSSAI document submissions, reviewer decisions, and expiry timestamps.
- **Moderation (`moderation_cases`)**: Polymorphic moderation queue (`moderatable`) supporting `Business`, `Product`, `Service`, and `Inquiry` reports and resolution decisions.
- **Audit Logging (`audit_logs`)**: Immutable event log capturing actor, target entity, old/new attribute snapshots, and metadata for subscription transitions, verifications, and moderation decisions.
