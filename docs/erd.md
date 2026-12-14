# HelpConnect — Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    ROLES ||--o{ USERS : assigns
    USERS ||--o{ BUSINESSES : owns
    USERS ||--o{ PAYMENTS : initiates
    USERS ||--o{ INQUIRIES : submits
    USERS ||--o{ BUSINESS_VERIFICATIONS : submits_or_reviews
    USERS ||--o{ MODERATION_CASES : reports_or_handles
    USERS ||--o{ AUDIT_LOGS : performs
    USERS ||--o{ PLATFORM_SETTINGS : updates

    STATES ||--o{ CITIES : contains
    CITIES ||--o{ LOCALITIES : contains
    STATES ||--o{ BUSINESSES : locates
    CITIES ||--o{ BUSINESSES : locates
    LOCALITIES ||--o{ BUSINESSES : locates

    CATEGORIES ||--o{ CATEGORIES : parent_of
    CATEGORIES ||--o{ BUSINESSES : primary_for
    BUSINESSES ||--o{ BUSINESS_CATEGORY : categorized_in
    CATEGORIES ||--o{ BUSINESS_CATEGORY : includes
    CATEGORIES ||--o{ PRODUCTS : classifies
    CATEGORIES ||--o{ SERVICES : classifies

    MEMBERSHIP_PLANS ||--o{ SUBSCRIPTIONS : defines
    BUSINESSES ||--o{ SUBSCRIPTIONS : holds_history_and_active_slot
    SUBSCRIPTIONS ||--o{ PAYMENTS : settled_by
    BUSINESSES ||--o{ PAYMENTS : billed_for

    BUSINESSES ||--o{ PRODUCTS : offers
    BUSINESSES ||--o{ SERVICES : offers
    BUSINESSES ||--o{ QR_CODES : publishes
    BUSINESSES ||--o{ INQUIRIES : receives
    PRODUCTS ||--o{ INQUIRIES : referenced_in
    SERVICES ||--o{ INQUIRIES : referenced_in

    BUSINESSES ||--o{ BUSINESS_VERIFICATIONS : verified_by
    BUSINESSES ||--o{ MODERATION_CASES : moderated_via
    BUSINESSES ||--o{ AUDIT_LOGS : audited_via

    ROLES {
        bigint id PK
        string name
        string slug UK
        boolean is_system
    }

    USERS {
        bigint id PK
        bigint role_id FK
        string name
        string email UK
        string phone UK
        enum status
        timestamp email_verified_at
        timestamp phone_verified_at
    }

    STATES {
        bigint id PK
        string name
        string slug UK
        string iso_code UK
        char tin_code UK
        enum type
    }

    CITIES {
        bigint id PK
        bigint state_id FK
        string name
        string slug
        string std_code
        boolean is_major
    }

    LOCALITIES {
        bigint id PK
        bigint city_id FK
        string name
        string slug
        char pincode
    }

    CATEGORIES {
        bigint id PK
        bigint parent_id FK
        string name
        string slug UK
        boolean is_featured
    }

    MEMBERSHIP_PLANS {
        bigint id PK
        string code UK
        string name
        string slug UK
        bigint price_paise
        char currency
        enum billing_cycle
        int duration_days
        json features
        boolean is_paid
    }

    BUSINESSES {
        bigint id PK
        bigint owner_id FK
        bigint primary_category_id FK
        bigint state_id FK
        bigint city_id FK
        bigint locality_id FK
        string name
        string slug UK
        string primary_phone
        char pincode
        string gst_number UK
        string microsite_slug UK
        string upi_id
        boolean digital_card_enabled
        enum status
        enum verification_status
    }

    SUBSCRIPTIONS {
        bigint id PK
        bigint business_id FK
        bigint membership_plan_id FK
        enum status
        bigint active_business_id UK
        bigint amount_paise
        char currency
        timestamp starts_at
        timestamp ends_at
    }

    PAYMENTS {
        bigint id PK
        bigint business_id FK
        bigint subscription_id FK
        bigint user_id FK
        string gateway
        string gateway_payment_id UK
        string idempotency_key UK
        bigint amount_paise
        bigint tax_paise
        bigint total_paise
        enum status
        boolean is_verified
        timestamp verified_at
    }

    PRODUCTS {
        bigint id PK
        bigint business_id FK
        bigint category_id FK
        string name
        string slug
        string sku
        bigint price_paise
        boolean is_available
    }

    SERVICES {
        bigint id PK
        bigint business_id FK
        bigint category_id FK
        string name
        string slug
        bigint price_paise
        enum price_type
        boolean is_available
    }

    QR_CODES {
        bigint id PK
        bigint business_id FK
        string code_token UK
        enum type
        string target_url
        string upi_uri
        bigint scan_count
    }

    INQUIRIES {
        bigint id PK
        bigint business_id FK
        bigint user_id FK
        bigint product_id FK
        bigint service_id FK
        string sender_name
        string sender_phone
        enum source
        enum status
    }

    BUSINESS_VERIFICATIONS {
        bigint id PK
        bigint business_id FK
        bigint submitted_by FK
        bigint reviewed_by FK
        enum document_type
        string document_number
        enum status
    }

    MODERATION_CASES {
        bigint id PK
        string moderatable_type
        bigint moderatable_id
        bigint reported_by FK
        bigint assigned_to FK
        enum reason
        enum status
        enum decision
    }

    AUDIT_LOGS {
        bigint id PK
        bigint actor_id FK
        string event
        string auditable_type
        bigint auditable_id
        json old_values
        json new_values
        timestamp created_at
    }

    PLATFORM_SETTINGS {
        bigint id PK
        string group
        string key UK
        text value
        string value_type
        bigint updated_by FK
    }
```
