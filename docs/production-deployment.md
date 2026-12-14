# Production deployment and readiness guide

## Required infrastructure

- PHP 8.2+ with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd` or the configured image processor, `json`, `xml`, `ctype`, and `tokenizer`.
- MySQL 8.x application database with a dedicated user limited to the application database; do not deploy with a root account.
- Redis for cache, sessions, queues, and rate-limit storage where configured.
- HTTPS reverse proxy with the original HTTPS scheme forwarded correctly.
- A process supervisor for queue workers and a scheduler trigger every minute.

## Environment

Copy [.env.example](../.env.example) to `.env`, set a real HTTPS `APP_URL`, generate `APP_KEY` with `php artisan key:generate --force`, and provide secrets through the deployment secret manager. Never commit `.env`, Razorpay keys, database passwords, SMTP passwords, or backup encryption keys.

Set `APP_ENV=production`, `APP_DEBUG=false`, `FORCE_HTTPS=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, and the real MySQL/Redis/mail values. Confirm Redis is reachable before enabling those drivers.

## Deploy

```text
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci && npm run build
php artisan storage:link
php artisan migrate --force
php artisan optimize
php artisan queue:restart
```

Run workers under a supervisor, for example `php artisan queue:work redis --tries=3 --backoff=10 --timeout=60`. Run `php artisan schedule:work` under a supervisor or invoke `php artisan schedule:run` from cron every minute. The scheduled commands are `privacy:purge-inquiry-data` and `subscriptions:notify`.

## Backups and restore

[backup-mysql.ps1](../ops/backup-mysql.ps1) creates a consistent `mysqldump`, encrypts it with GPG, and removes files older than the configured retention. Run it from a restricted scheduler identity with `DB_*`, `BACKUP_DIRECTORY`, and `BACKUP_GPG_RECIPIENT` supplied outside source control. Store backups in encrypted off-host storage with access logging.

For a restore drill, decrypt a copy into an isolated MySQL instance, create the application user, import the dump, run `php artisan migrate:status`, and execute the focused feature tests. Record the restore timestamp and row/checksum validation; never test restore by overwriting production.

## Security checks

CSRF remains enabled except for the raw Razorpay webhook. Blade output is escaped by default. Uploads use MIME, dimension, and size validation plus a media quota. Business and admin ownership gates are server-side. Payment signatures, payment amount, currency, order ID, business, and idempotent webhook event IDs are checked on the backend. Public health output contains only component statuses and environment name, never credentials or exception details.

## Go/no-go checklist

- [ ] Production `.env` exists only in the secret-managed deployment environment.
- [ ] `APP_DEBUG=false`, `APP_ENV=production`, real HTTPS URL, secure cookies, and trusted proxy configuration verified.
- [ ] MySQL least-privilege user and TLS/network restrictions verified.
- [ ] Redis cache, session, queue, and rate-limit connectivity verified.
- [ ] `php artisan migrate:status` is clean; `php artisan optimize` completed.
- [ ] Queue worker is running; failed jobs are monitored and retry policy verified.
- [ ] Scheduler is running; reminder and expiry commands have been dry-run/tested.
- [ ] SMTP email reminder delivered in a sandbox; SMS/WhatsApp remain disabled unless a provider is configured.
- [ ] Encrypted backup created, retained, and restored into an isolated database.
- [ ] Razorpay test-mode signature, replay, amount mismatch, failure, capture, and refund scenarios passed.
- [ ] Public, owner, and Super Admin routes tested over HTTPS.
- [ ] Load test run against production-like infrastructure and results recorded for p50/p95/p99, errors, DB, Redis, and queue delay.

Production readiness is not granted by this document alone; every unchecked item must pass in the target deployment environment.
