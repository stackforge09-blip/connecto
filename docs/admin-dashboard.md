# Super Admin dashboard

All routes under `/admin` use `auth`, `account.active`, `verified`, and `super_admin` middleware. Controllers also call the `access-admin-dashboard` gate before sensitive operations.

## Areas

- `/admin/dashboard`: operational counts, payment-based revenue, verification queue, user lifecycle, and audit events.
- `/admin/businesses`: search, status/verification filters, pagination, detail review, verify/reject/suspend/restore.
- `/admin/categories`: unlimited parent-child taxonomy management. A category with businesses or children cannot be deleted.
- `/admin/locations`: validated CSV import for `state,state_iso,city,locality,pincode`; unique model keys make repeat imports safe.
- `/admin/inquiries`: owner-restricted lead data for authorized administrators.

Revenue is calculated from verified captured `payments.total_paise`. Refunds are calculated separately from refunded payment rows; net revenue is gross captured value minus refunds. Subscription rows are never used as revenue.

All moderation and taxonomy mutations call `AuditLog::record()` with actor, target, action, and before/after values. Secrets and gateway payloads are not copied into admin audit records.
