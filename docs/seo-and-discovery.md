# HelpConnect — SEO, Discovery & Query Performance Documentation

## 1. SEO-Friendly URL Structure
- **Homepage**: `/` (`home`)
- **Search Engine**: `/search` (`search`)
- **Autocomplete Suggestions**: `/search/suggestions` (`search.suggestions`, rate-limited 30 req/min/IP)
- **Category Hierarchy**: `/category/{slug}` (`category.show`) — supports unlimited `parent_id` depth with breadcrumb ancestors and descendant aggregation
- **State / City Directory**: `/{state}/{city}` (`location.city`) — e.g. `/maharashtra/mumbai`
- **State / City / Category Directory**: `/{state}/{city}/{category}` (`location.city.category`) — e.g. `/maharashtra/mumbai/restaurants-food`
- **Public Business Profile**: `/business/{slug}` (`business.public.show`)
- **XML Sitemap**: `/sitemap.xml` (`sitemap`)

Reserved route prefixes (`account`, `admin`, `business`, `category`, `email`, `login`, `register`, `logout`, `forgot-password`, `reset-password`, `search`, `sitemap.xml`, `up`) are explicitly excluded from the `/{state}/{city}` catch-all constraint so application routes are never shadowed.

## 2. Dynamic Meta Tags & Structured Data
Implemented in `App\Services\SeoMetadataService` and rendered via `resources/views/layouts/app.blade.php`:
- Dynamic `<title>`, `<meta name="description">`, `<link rel="canonical">`, and OpenGraph tags (`og:title`, `og:description`, `og:type`, `og:url`).
- JSON-LD (`application/ld+json`) schemas:
  - Homepage: `WebSite` with `SearchAction`
  - Search: `SearchResultsPage`
  - Category / City pages: `CollectionPage` + Bootstrap 5 `BreadcrumbList`
  - Business Profile: `LocalBusiness` with `PostalAddress` (`addressCountry: "IN"`), `telephone`, optional `GeoCoordinates`, and `AggregateRating`

## 3. Privacy-Safe Proximity Search
- `SearchController` and `BusinessSearchService` only apply `lat`/`lng` Haversine filtering when `location_consent=1` is explicitly supplied by the user.
- Precise user coordinates are never persisted or echoed back into rendered HTML or JSON responses; only coarse distances (`Within 1 km` or `X.X km away`) are shown via `App\Support\GeoDistance::formatCoarseDistance()`.

## 4. Query Performance & Observed MySQL EXPLAIN Plans
- **No `SELECT *` on search listings**: `BusinessSearchService::LISTING_COLUMNS` projects only the 20 columns required by listing cards, with explicit column lists on every eager-loaded relation (`primaryCategory`, `state`, `city`, `locality`, `activeSubscription`, `membershipPlan`, `payments`, `services`).
- **N+1 Prevention**: `Business::hasValidPaidEntitlement()` and `Business::hasFeature()` evaluate already eager-loaded `activeSubscription`, `membershipPlan`, and `payments` relations in memory when loaded.
- **Observed MySQL `EXPLAIN` Plans on `helpconnect`**:
  - `MATCH(businesses.name, businesses.tagline, businesses.description) AGAINST ('+Dakshin*' IN BOOLEAN MODE)` → `type: fulltext`, `key: ft_businesses_search`, `rows: 1`
  - `status = 'published' AND latitude BETWEEN ... AND longitude BETWEEN ...` → `type: range`, `key: idx_businesses_status_lat_lng`, `Extra: Using index condition`
  - `status = 'published' AND city_id = ... AND primary_category_id = ...` → `type: ref`, `rows: 1`, candidate `idx_businesses_city_cat_status`
