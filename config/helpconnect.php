<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Platform Identity & Defaults
    |--------------------------------------------------------------------------
    */
    'platform' => [
        'name' => env('HELPCONNECT_PLATFORM_NAME', 'HelpConnect'),
        'tagline' => 'India Local Business Directory & Discovery Platform',
        'support_email' => env('HELPCONNECT_SUPPORT_EMAIL', 'support@helpconnect.in'),
        'support_phone' => env('HELPCONNECT_SUPPORT_PHONE', '+919800000000'),
        'country_code' => 'IN',
        'timezone' => 'Asia/Kolkata',
    ],

    /*
    |--------------------------------------------------------------------------
    | Currency & Monetary Representation
    |--------------------------------------------------------------------------
    | All monetary values across the database and domain services are stored
    | strictly as integer paise (1 INR = 100 paise) to avoid floating-point
    | rounding errors.
    */
    'currency' => [
        'code' => 'INR',
        'symbol' => '₹',
        'subunit_name' => 'paise',
        'subunit_multiplier' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | Indian Phone Configuration
    |--------------------------------------------------------------------------
    */
    'phone' => [
        'country_calling_code' => '+91',
        'national_length' => 10,
        'mobile_regex' => '/^[6-9]\d{9}$/',
        'e164_regex' => '/^\+91[6-9]\d{9}$/',
    ],

    /*
    |--------------------------------------------------------------------------
    | Membership Plans & Pricing (in integer paise)
    |--------------------------------------------------------------------------
    */
    'membership' => [
        'free_plan_code' => 'free',
        'premium_plan_code' => 'premium_annual',

        'plans' => [
            'free' => [
                'code' => 'free',
                'name' => 'Free Listing',
                'slug' => 'free-listing',
                'description' => 'Basic directory presence with verified business profile and public listing.',
                'price_paise' => (int) env('HELPCONNECT_FREE_PRICE_PAISE', 0),
                'currency' => 'INR',
                'billing_cycle' => 'lifetime',
                'duration_days' => null,
                'is_paid' => false,
                'is_default' => true,
                'sort_order' => 1,
                'features' => [
                    'directory_listing' => true,
                    'microsite' => false,
                    'product_catalog' => false,
                    'service_listings' => false,
                    'digital_business_card' => false,
                    'upi_payment_details' => false,
                    'qr_code' => false,
                    'inquiry_management' => false,
                    'max_products' => 0,
                    'max_services' => 0,
                ],
            ],
            'premium_annual' => [
                'code' => 'premium_annual',
                'name' => 'Premium Annual',
                'slug' => 'premium-annual',
                'description' => 'Complete digital storefront at ₹99/year including microsite, products, services, digital card, UPI, QR code, and inquiry management.',
                'price_paise' => (int) env('HELPCONNECT_PREMIUM_PRICE_PAISE', 9900),
                'currency' => 'INR',
                'billing_cycle' => 'yearly',
                'duration_days' => (int) env('HELPCONNECT_PREMIUM_DURATION_DAYS', 365),
                'is_paid' => true,
                'is_default' => false,
                'sort_order' => 2,
                'features' => [
                    'directory_listing' => true,
                    'microsite' => true,
                    'product_catalog' => true,
                    'service_listings' => true,
                    'digital_business_card' => true,
                    'upi_payment_details' => true,
                    'qr_code' => true,
                    'inquiry_management' => true,
                    'max_products' => 100,
                    'max_services' => 50,
                ],
            ],
        ],

        'paid_features' => [
            'microsite',
            'product_catalog',
            'service_listings',
            'digital_business_card',
            'upi_payment_details',
            'qr_code',
            'inquiry_management',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Verification & Moderation Defaults
    |--------------------------------------------------------------------------
    */
    'verification' => [
        'require_document_for_verified_badge' => true,
        'allowed_document_types' => [
            'gst_certificate',
            'udyam_aadhaar',
            'shop_act',
            'pan_card',
            'fssai',
            'other',
        ],
    ],

    'moderation' => [
        'auto_publish_new_businesses' => false,
    ],

    'privacy' => [
        'inquiry_retention_days' => (int) env('INQUIRY_RETENTION_DAYS', 365),
    ],

    'spam' => [
        'captcha_enabled' => (bool) env('INQUIRY_CAPTCHA_ENABLED', false),
        'recaptcha_secret' => env('RECAPTCHA_SECRET'),
    ],

    'media' => [
        'max_files_per_business' => (int) env('MEDIA_MAX_FILES_PER_BUSINESS', 200),
        'thumbnail_max_dimension' => (int) env('MEDIA_THUMBNAIL_MAX_DIMENSION', 640),
    ],

    'notifications' => [
        'email_enabled' => (bool) env('MEMBERSHIP_EMAIL_NOTIFICATIONS', true),
        'sms_enabled' => (bool) env('MEMBERSHIP_SMS_NOTIFICATIONS', false),
        'whatsapp_enabled' => (bool) env('MEMBERSHIP_WHATSAPP_NOTIFICATIONS', false),
    ],
];
