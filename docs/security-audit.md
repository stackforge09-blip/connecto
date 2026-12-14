# Security audit report

## Implemented controls

- Authentication uses Laravel session authentication, password hashing, email verification, account status checks, and existing login/registration/password-reset throttles.
- Admin, business ownership, Premium, and inquiry access are enforced by middleware/policies/gates on the server; UI visibility is not the authorization boundary.
- CSRF remains enabled for web forms; the Razorpay webhook is the only CSRF exception because it is authenticated with its raw-body signature.
- Blade templates use escaped output by default. Query construction uses Eloquent bindings and explicit columns; no user input is concatenated into SQL values.
- Uploads validate image MIME/types, dimensions, and size. Media has a per-business quota and queued thumbnail processing.
- Inquiry forms use server validation, honeypots, throttling, consent, Indian phone validation, duplicate detection, and owner/admin-only lead access.
- Razorpay verifies checkout signatures against the stored order, fetches authoritative payment state, checks payment ID/order ID/amount/currency/business association, stores webhook event IDs, and activates entitlements only from verified captured payments.
- Public cache excludes payment decisions and private lead data. Cache versions are invalidated when public business/catalog/subscription data changes.
- Security response headers include nosniff, same-origin framing, and strict-origin cross-origin referrer policy.
- Health output reports only component status and environment; it does not return credentials, exception messages, or configuration secrets.

## Deployment checks still required

- Configure a real secret-managed production `.env`; the repository cannot verify external secret storage, firewall rules, TLS certificates, or least-privilege MySQL credentials.
- Configure trusted reverse-proxy headers before enabling `FORCE_HTTPS=true`; otherwise the application may redirect every request incorrectly.
- Verify Redis, SMTP, queue workers, scheduler, encrypted off-host backups, and Razorpay test-mode credentials on the target host.
- Run the security tests and payment test matrix against the deployed build, not only the local test database.

## Known operational caveat

The checked-in local `.env` remains a developer configuration with HTTP, database cache/queue, and debug enabled because this workspace does not have the production domain, Redis service, mail provider, or deployment secrets. [.env.example](../.env.example) contains the production-safe defaults to apply through deployment secret management. Therefore this audit does not certify the current local workspace as production-ready.
