# HelpConnect — Database Indexing & Constraint Documentation

All tables use InnoDB with `utf8mb4` / `utf8mb4_unicode_ci`, compatible with both MySQL 8.x and MariaDB 10.4+.

## 1. Unique Constraints
| Table | Constraint Name | Columns | Purpose |
| :--- | :--- | :--- | :--- |
| `roles` | `uniq_roles_slug` | `(slug)` | Guarantees canonical role identifiers (`super_admin`, `business_owner`, `public_visitor`). |
| `users` | `uniq_users_phone` | `(phone)` | Prevents duplicate Indian mobile numbers across accounts (allows multiple `NULL`s). |
| `states` | `uniq_states_slug`, `uniq_states_iso_code`, `uniq_states_tin_code` | `(slug)`, `(iso_code)`, `(tin_code)` | Guarantees unique state/UT slugs, ISO codes, and GST TIN codes. |
| `cities` | `uniq_cities_state_slug` | `(state_id, slug)` | Allows identically named cities in different states while preventing duplicates within a state. |
| `localities` | `uniq_localities_city_slug` | `(city_id, slug)` | Prevents duplicate locality slugs inside the same city. |
| `categories` | `uniq_categories_slug` | `(slug)` | Canonical URL slug for category browsing. |
| `membership_plans` | `uniq_membership_plans_code`, `uniq_membership_plans_slug` | `(code)`, `(slug)` | Uniquely identifies `free` and `premium_annual` plans. |
| `businesses` | `uniq_businesses_slug`, `uniq_businesses_gst`, `uniq_businesses_microsite_slug` | `(slug)`, `(gst_number)`, `(microsite_slug)` | Enforces unique directory URLs, GSTINs, and custom microsite handles. |
| `business_category` | `uniq_business_category` | `(business_id, category_id)` | Prevents duplicate category assignments per business. |
| `subscriptions` | `uniq_subscriptions_active_business` | `(active_business_id)` | **Critical business rule**: `active_business_id` equals `business_id` only when `status = 'active'` and is `NULL` otherwise, enforcing at most **one current active entitlement per business** while allowing unlimited historical rows. |
| `payments` | `uniq_payments_gateway_payment_id`, `uniq_payments_idempotency` | `(gateway_payment_id)`, `(idempotency_key)` | Prevents duplicate payment captures and webhook replay. |
| `products` | `uniq_products_biz_slug`, `uniq_products_biz_sku` | `(business_id, slug)`, `(business_id, sku)` | Scopes product slugs and SKUs uniquely per business. |
| `services` | `uniq_services_biz_slug` | `(business_id, slug)` | Scopes service slugs uniquely per business. |
| `qr_codes` | `uniq_qr_codes_token` | `(code_token)` | Globally unique QR lookup token. |
| `platform_settings` | `uniq_platform_settings_key` | `(key)` | Unique configuration key. |

## 2. Composite Indexes (Query-Path Optimized)
| Table | Index Name | Columns | Supported Query Pattern |
| :--- | :--- | :--- | :--- |
| `users` | `idx_users_role_status` | `(role_id, status)` | Filtering active users by role. |
| `states` | `idx_states_active_sort` | `(is_active, sort_order, name)` | Ordered active states dropdowns. |
| `cities` | `idx_cities_state_active_major`, `idx_cities_active_name` | `(state_id, is_active, is_major)`, `(is_active, name)` | Major city selectors & state-scoped city lookups. |
| `localities` | `idx_localities_city_pincode`, `idx_localities_pincode_active` | `(city_id, pincode)`, `(pincode, is_active)` | PIN-code and city locality filtering. |
| `categories` | `idx_categories_parent_active_sort`, `idx_categories_featured_active` | `(parent_id, is_active, sort_order)`, `(is_featured, is_active)` | Category tree navigation and homepage featured grid. |
| `membership_plans` | `idx_plans_active_paid_sort` | `(is_active, is_paid, sort_order)` | Pricing page plan listing. |
| `businesses` | `idx_businesses_city_cat_status` | `(city_id, primary_category_id, status)` | Core Justdial-style directory search (`city + category + published`). |
| `businesses` | `idx_businesses_location` | `(state_id, city_id, locality_id)` | Geographic drill-down queries. |
| `businesses` | `idx_businesses_owner_status` | `(owner_id, status)` | Owner dashboard listing management. |
| `businesses` | `idx_businesses_verif_status_feat` | `(verification_status, status, is_featured)` | Featured/verified business badges & ranking. |
| `businesses` | `idx_businesses_pincode_status` | `(pincode, status)` | PIN-code proximity search. |
| `business_category` | `idx_biz_cat_lookup` | `(category_id, is_primary, business_id)` | Reverse lookup of businesses in secondary categories. |
| `subscriptions` | `idx_subscriptions_biz_status_ends`, `idx_subscriptions_plan_status`, `idx_subscriptions_status_ends` | `(business_id, status, ends_at)`, `(membership_plan_id, status)`, `(status, ends_at)` | Entitlement history, renewal/expiry sweeps, and plan analytics. |
| `payments` | `idx_payments_sub_status_verified`, `idx_payments_biz_status_paid`, `idx_payments_gateway_order` | `(subscription_id, status, is_verified)`, `(business_id, status, paid_at)`, `(gateway, gateway_order_id)` | Entitlement payment verification & gateway reconciliation. |
| `products` | `idx_products_biz_avail_sort` | `(business_id, is_available, sort_order)` | Microsite product catalog rendering. |
| `services` | `idx_services_biz_avail_sort` | `(business_id, is_available, sort_order)` | Microsite service catalog rendering. |
| `qr_codes` | `idx_qr_codes_biz_type_active` | `(business_id, type, is_active)` | Active QR retrieval per business & channel. |
| `inquiries` | `idx_inquiries_biz_status_created`, `idx_inquiries_user_created`, `idx_inquiries_sender_phone` | `(business_id, status, created_at)`, `(user_id, created_at)`, `(sender_phone)` | Business CRM inquiry inbox & lead deduping by Indian mobile. |
| `business_verifications` | `idx_verifications_biz_status`, `idx_verifications_status_submitted`, `idx_verifications_reviewer` | `(business_id, status)`, `(status, submitted_at)`, `(reviewed_by, reviewed_at)` | Admin KYC/document review queue. |
| `moderation_cases` | `idx_moderation_morph`, `idx_moderation_status_created`, `idx_moderation_assigned_status` | `(moderatable_type, moderatable_id)`, `(status, created_at)`, `(assigned_to, status)` | Polymorphic moderation queue. |
| `audit_logs` | `idx_audit_morph_created`, `idx_audit_actor_created`, `idx_audit_event_created` | `(auditable_type, auditable_id, created_at)`, `(actor_id, created_at)`, `(event, created_at)` | Chronological compliance & entity audit trails. |
| `platform_settings` | `idx_platform_settings_group_public` | `(group, is_public)` | Grouped configuration loading. |

## 3. FULLTEXT Indexes
| Table | Index Name | Columns | Purpose |
| :--- | :--- | :--- | :--- |
| `categories` | `ft_categories_search` | `(name, description)` | Fast keyword matching across categories. |
| `businesses` | `ft_businesses_search` | `(name, tagline, description)` | Natural-language business discovery search (`Business::scopeSearchFullText()`). |
| `products` | `ft_products_search` | `(name, short_description, description)` | Product catalog search. |
| `services` | `ft_services_search` | `(name, short_description, description)` | Service listing search. |
