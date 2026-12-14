# Premium microsite module

Premium microsite editing is available only while a business has a valid active paid subscription backed by a verified captured payment. The middleware checks this on every owner-side microsite, service, product, and UPI settings operation. When a subscription expires, existing catalog rows remain in the database for future renewal but are no longer published as Premium sections.

## Routes

- Public storefront: `/business/{slug}` (accepts the generated slug or an owner-approved `microsite_slug`)
- Digital card: `/business/{slug}/card`
- Inquiry capture: `POST /business/{slug}/inquiries`
- Owner manager: `/business/listings/{business}/microsite`
- Owner service/product CRUD: nested microsite routes under the manager

## Media

Images are validated as JPEG, PNG, or WebP with minimum dimensions and file-size limits. Files are stored on Laravel’s `public` disk under the business directory. When the GD extension is available, a WebP thumbnail is generated at 640px maximum dimension. Publish the storage symlink once per environment:

```bash
php artisan storage:link
```

If GD is unavailable, the original validated image remains usable and the thumbnail path is left null; the application does not accept arbitrary file extensions as images.

## Catalog prices

The forms accept whole rupees for usability and convert them to integer paise before persistence. The `price_paise` and `compare_at_price_paise` database fields remain the source of truth. No cart or ecommerce checkout is implemented.

## UPI and QR

The UPI URI is generated as:

```text
upi://pay?pa=<url-encoded-id>&pn=<url-encoded-payee>&cu=INR
```

The payee name and UPI ID are URL-encoded, and no PIN, card data, or bank credential is collected. The QR image is generated dynamically from this URI through the configured QR image endpoint used by `UpiQrService`; the storefront explicitly states that scanning a QR code does not prove a successful payment.

## Ownership and slugs

All owner operations use the existing business ownership middleware plus the Premium entitlement middleware. Custom microsite slugs are normalized, checked against reserved platform words, and checked against the unique `businesses.microsite_slug` column. A different owner cannot update another business’s settings or catalog rows.
