# HelpConnect performance audit and scale plan

## Audit baseline

The application was audited on 14 December 2026 from the Laravel source and local MySQL test environment. There is no production traffic trace, Redis instance, or target production host attached to this workspace, so this document does not claim a 500,000-visitor capacity.

Observed before optimization:

- Cache default: database store.
- Queue default: database driver; no application jobs existed.
- Homepage: multiple uncached state, city, category, listing, service, and aggregate queries on every request.
- Search: already uses explicit listing columns, eager loading, MySQL full-text predicates, and location/category composite indexes. Suggestions executed four uncached lookup groups per request.
- Media: thumbnail generation ran synchronously in the web request using GD when available.
- Private payment/entitlement checks and inquiries were not placed in public caches.

Implemented after optimization:

- Versioned public cache service for homepage sections, category/location reference data, and suggestions.
- Public cache invalidation on business, category, product, service, and subscription mutations. Versioning avoids needing a wildcard delete and makes stale public snapshots unreachable after mutation.
- Redis-ready cache and queue defaults in [.env.example](../.env.example); local [.env](../.env) is intentionally unchanged because Redis is not installed/running on this machine.
- Retryable thumbnail queue job with three attempts, 10-second backoff, 60-second timeout, WebP output, and a configurable per-business media quota.
- Existing explicit projections and indexes retained; no payment decision, Premium entitlement, inquiry, phone, email, or owner data is cached.

## Measurement plan

Monthly active visitors are not a concurrency target. Before production launch, capture 7–14 days of access logs and measure real requests per session, cacheability, session duration, and peak-hour traffic. Use that trace to set the final target.

Initial capacity scenario for a controlled test only:

| Input | Scenario assumption |
|---|---:|
| Monthly active visitors | 500,000 |
| Daily active share | 20% |
| Peak-hour share of daily activity | 10% |
| Page requests per active visitor in peak hour | 2 |
| Calculated peak-hour average | about 5.6 requests/second |
| Burst multiplier for test | 5x |
| Initial burst target | about 28 requests/second |
| Initial concurrency stages | 25, 50, 100 virtual users |

The first test should run at 10, 25, and 50 RPS, then a 100-user sustained stage. Increase only after error rate and database saturation remain acceptable. Record p50/p95/p99 latency, HTTP errors, MySQL CPU/connections/slow queries, Redis hit ratio and memory, queue wait time, PHP worker saturation, and image-job failures.

Run the public-read test with [public-directory.js](../load-tests/public-directory.js). Set `BASE_URL`, `CATEGORY_URL`, `CITY_URL`, and `BUSINESS_URL` to real published routes. Keep `RUN_INQUIRY_TEST=false` unless a dedicated disposable test business and mail/lead policy are configured.

## Acceptance gates

- Error rate below 1% at the agreed peak scenario.
- p95 and p99 targets agreed with product before the test; do not infer them from local development.
- No unbounded query count growth with result size.
- Redis cache hit ratio measured separately for each public cache family.
- Queue delay remains below the agreed media/email freshness target.
- EXPLAIN and EXPLAIN ANALYZE plans are captured for search, category, city, and microsite queries on a production-like dataset.

## Production commands

Use Redis for `CACHE_STORE` and `QUEUE_CONNECTION`, then run `php artisan optimize` after configuration changes. Run queue workers under a process supervisor with `--tries=3 --backoff=10`, and monitor `failed_jobs`. Do not run `php artisan queue:work` without a supervisor in production.
