<?php

namespace Database\Seeders;

use App\Enums\BusinessStatus;
use App\Enums\PaymentStatus;
use App\Enums\QrCodeType;
use App\Enums\ServicePriceType;
use App\Enums\SubscriptionStatus;
use App\Enums\VerificationStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use App\Models\Locality;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\Product;
use App\Models\QrCode;
use App\Models\Service;
use App\Models\User;
use App\Services\SubscriptionEntitlementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoDirectorySeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('email', 'owner@helpconnect.in')->firstOrFail();
        $premiumPlan = MembershipPlan::query()->where('code', MembershipPlan::PREMIUM_ANNUAL_CODE)->firstOrFail();
        $entitlementService = app(SubscriptionEntitlementService::class);

        // Add 3rd-level nested categories for unlimited hierarchy verification
        $indianRestaurants = Category::query()->where('slug', 'indian-restaurants')->first();
        if ($indianRestaurants) {
            Category::query()->updateOrCreate(
                ['slug' => 'south-indian-restaurants'],
                [
                    'parent_id' => $indianRestaurants->id,
                    'name' => 'South Indian Restaurants',
                    'description' => 'Authentic dosa, idli, filter coffee, and regional South Indian dining.',
                    'icon_class' => 'bi-cup-hot',
                    'sort_order' => 1,
                    'is_featured' => false,
                    'is_active' => true,
                ]
            );
        }

        $dentalClinics = Category::query()->where('slug', 'dental-clinics')->first();
        if ($dentalClinics) {
            Category::query()->updateOrCreate(
                ['slug' => 'orthodontics-braces'],
                [
                    'parent_id' => $dentalClinics->id,
                    'name' => 'Orthodontics & Braces',
                    'description' => 'Specialist dental aligners, braces, and smile correction clinics.',
                    'icon_class' => 'bi-heart-pulse',
                    'sort_order' => 1,
                    'is_featured' => false,
                    'is_active' => true,
                ]
            );
        }

        $listings = [
            [
                'name' => 'Dakshin Spice Kitchen',
                'slug' => 'dakshin-spice-kitchen-mumbai',
                'tagline' => 'Authentic Udupi Dosa, Filter Coffee & Thali in Andheri West',
                'description' => 'Family-friendly South Indian vegetarian restaurant serving crispy ghee roast dosas, idlis, and fresh filter kaapi.',
                'category_slug' => 'south-indian-restaurants',
                'city_slug' => 'mumbai',
                'locality_slug' => 'andheri-west',
                'pincode' => '400053',
                'phone' => '+919820400053',
                'address' => 'Shop 4, Lokhandwala Complex, Andheri West',
                'lat' => 19.1364000,
                'lng' => 72.8296000,
                'verified' => true,
                'featured' => true,
                'premium' => true,
                'rating' => 4.80,
                'reviews' => 245,
                'services' => [
                    ['Corporate Tiffin Catering', 'starting_from', 25000, true],
                    ['Festival Banana Leaf Thali', 'fixed', 35000, true],
                ],
                'products' => [
                    ['Filter Coffee Powder 500g', 28000, 'pack'],
                    ['Homemade Gunpowder Podi', 15000, 'jar'],
                ],
            ],
            [
                'name' => 'SmileCraft Dental & Implant Studio',
                'slug' => 'smilecraft-dental-koramangala-bengaluru',
                'tagline' => 'Painless Root Canal, Clear Aligners & Cosmetic Dentistry',
                'description' => 'NABH-aligned dental clinic in Koramangala offering digital X-rays, aligners, and pediatric dental care.',
                'category_slug' => 'orthodontics-braces',
                'city_slug' => 'bengaluru',
                'locality_slug' => 'koramangala',
                'pincode' => '560034',
                'phone' => '+919845560034',
                'address' => '80 Feet Road, 4th Block, Koramangala',
                'lat' => 12.9352000,
                'lng' => 77.6245000,
                'verified' => true,
                'featured' => true,
                'premium' => true,
                'rating' => 4.90,
                'reviews' => 189,
                'services' => [
                    ['Dental Consultation & Digital Scan', 'fixed', 50000, true],
                    ['Clear Aligners Assessment', 'starting_from', 4500000, true],
                ],
                'products' => [],
            ],
            [
                'name' => 'CoolBreeze AC & Appliance Care',
                'slug' => 'coolbreeze-ac-care-pune',
                'tagline' => 'Same-Day Split AC Jet Servicing, Gas Refill & Installation',
                'description' => 'Certified HVAC technicians serving Kothrud, Baner, and Viman Nagar with 90-day service warranty.',
                'category_slug' => 'ac-repair-servicing',
                'city_slug' => 'pune',
                'locality_slug' => 'kothrud',
                'pincode' => '411038',
                'phone' => '+919822411038',
                'address' => 'Paud Road, Near Karve Statue, Kothrud',
                'lat' => 18.5074000,
                'lng' => 73.8077000,
                'verified' => true,
                'featured' => true,
                'premium' => true,
                'rating' => 4.65,
                'reviews' => 112,
                'services' => [
                    ['Split AC Foam Jet Servicing', 'fixed', 59900, true],
                    ['AC Gas Refill & Leak Check', 'starting_from', 180000, true],
                ],
                'products' => [],
            ],
            [
                'name' => 'Rajdhani Tax & GST Associates',
                'slug' => 'rajdhani-tax-gst-connaught-place-delhi',
                'tagline' => 'GST Registration, Income Tax Filing & Company Incorporation',
                'description' => 'Chartered accounting and MSME compliance firm in Connaught Place assisting startups and traders.',
                'category_slug' => 'gst-tax-consultants',
                'city_slug' => 'new-delhi',
                'locality_slug' => 'connaught-place',
                'pincode' => '110001',
                'phone' => '+919811110001',
                'address' => 'M-42, Outer Circle, Connaught Place',
                'lat' => 28.6315000,
                'lng' => 77.2167000,
                'verified' => true,
                'featured' => false,
                'premium' => false,
                'rating' => 4.50,
                'reviews' => 64,
                'services' => [
                    ['Monthly GST Return Filing', 'starting_from', 99900, false],
                ],
                'products' => [],
            ],
            [
                'name' => 'Deccan Auto Works & Wheel Alignment',
                'slug' => 'deccan-auto-works-hyderabad',
                'tagline' => 'Multi-Brand Car Periodic Service, Denting & 3D Alignment',
                'description' => 'Full-service automotive garage in Madhapur with OBD diagnostics and genuine OEM spare parts.',
                'category_slug' => 'car-service-centers',
                'city_slug' => 'hyderabad',
                'locality_slug' => 'madhapur',
                'pincode' => '500081',
                'phone' => '+919849500081',
                'address' => 'Plot 19, Kavuri Hills Road, Madhapur',
                'lat' => 17.4401000,
                'lng' => 78.3910000,
                'verified' => false,
                'featured' => false,
                'premium' => false,
                'rating' => 4.30,
                'reviews' => 41,
                'services' => [
                    ['3D Wheel Alignment & Balancing', 'fixed', 75000, true],
                ],
                'products' => [],
            ],
            [
                'name' => 'Kaveri Silk & Bridal Boutique',
                'slug' => 'kaveri-silk-boutique-chennai',
                'tagline' => 'Handloom Kanjeevaram Sarees & Custom Bridal Blouses',
                'description' => 'Heritage silk showroom in T. Nagar offering pure zari Kanjeevaram weaves and bespoke tailoring.',
                'category_slug' => 'clothing-boutiques',
                'city_slug' => 'chennai',
                'locality_slug' => 't-nagar',
                'pincode' => '600017',
                'phone' => '+919840600017',
                'address' => 'Usman Road, T. Nagar',
                'lat' => 13.0418000,
                'lng' => 80.2341000,
                'verified' => true,
                'featured' => true,
                'premium' => true,
                'rating' => 4.85,
                'reviews' => 158,
                'services' => [
                    ['Bridal Blouse Hand Embroidery', 'starting_from', 250000, true],
                ],
                'products' => [
                    ['Pure Mulberry Kanjeevaram Saree', 1850000, 'piece'],
                ],
            ],
        ];

        foreach ($listings as $item) {
            $category = Category::query()->where('slug', $item['category_slug'])->first();
            $city = City::query()->where('slug', $item['city_slug'])->first();
            $locality = $city ? Locality::query()->where('city_id', $city->id)->where('slug', $item['locality_slug'])->first() : null;

            if (! $category || ! $city) {
                continue;
            }

            $business = Business::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'owner_id' => $owner->id,
                    'primary_category_id' => $category->id,
                    'state_id' => $city->state_id,
                    'city_id' => $city->id,
                    'locality_id' => $locality?->id,
                    'name' => $item['name'],
                    'tagline' => $item['tagline'],
                    'description' => $item['description'],
                    'primary_phone' => $item['phone'],
                    'address_line_1' => $item['address'],
                    'pincode' => $item['pincode'],
                    'latitude' => $item['lat'],
                    'longitude' => $item['lng'],
                    'microsite_slug' => $item['premium'] ? $item['slug'] : null,
                    'upi_id' => $item['premium'] ? Str::slug($item['name'], '').'@okicici' : null,
                    'upi_display_name' => $item['premium'] ? $item['name'] : null,
                    'digital_card_enabled' => $item['premium'],
                    'status' => BusinessStatus::Published,
                    'verification_status' => $item['verified'] ? VerificationStatus::Verified : VerificationStatus::Unverified,
                    'verified_at' => $item['verified'] ? now() : null,
                    'is_featured' => $item['featured'],
                    'average_rating' => $item['rating'],
                    'total_reviews' => $item['reviews'],
                ]
            );

            $business->categories()->syncWithoutDetaching([
                $category->id => ['is_primary' => true],
            ]);

            foreach ($item['services'] as $index => [$svcName, $priceType, $pricePaise, $svcFeatured]) {
                Service::query()->updateOrCreate(
                    [
                        'business_id' => $business->id,
                        'slug' => Str::slug($svcName),
                    ],
                    [
                        'category_id' => $category->id,
                        'name' => $svcName,
                        'short_description' => "{$svcName} by {$business->name}.",
                        'price_paise' => $pricePaise,
                        'price_type' => ServicePriceType::from($priceType),
                        'currency' => 'INR',
                        'duration_minutes' => 60,
                        'is_available' => true,
                        'is_featured' => $svcFeatured,
                        'sort_order' => $index + 1,
                    ]
                );
            }

            foreach ($item['products'] as $index => [$prodName, $pricePaise, $unit]) {
                Product::query()->updateOrCreate(
                    [
                        'business_id' => $business->id,
                        'slug' => Str::slug($prodName),
                    ],
                    [
                        'category_id' => $category->id,
                        'name' => $prodName,
                        'short_description' => "{$prodName} available at {$business->name}.",
                        'price_paise' => $pricePaise,
                        'currency' => 'INR',
                        'unit' => $unit,
                        'is_available' => true,
                        'is_featured' => true,
                        'sort_order' => $index + 1,
                    ]
                );
            }

            if ($item['premium']) {
                if (! $business->hasValidPaidEntitlement()) {
                    $pending = $entitlementService->createPendingPaidSubscription($business, $premiumPlan);
                    $payment = Payment::query()->create([
                        'business_id' => $business->id,
                        'subscription_id' => $pending->id,
                        'user_id' => $owner->id,
                        'gateway' => 'razorpay',
                        'gateway_order_id' => 'order_demo_'.$business->id,
                        'gateway_payment_id' => 'pay_demo_'.$business->id.'_'.Str::random(6),
                        'idempotency_key' => 'demo_premium_'.$business->id.'_'.Str::random(8),
                        'amount_paise' => 9900,
                        'tax_paise' => 0,
                        'total_paise' => 9900,
                        'currency' => 'INR',
                        'status' => PaymentStatus::Captured,
                        'payment_method' => 'upi',
                        'upi_vpa' => 'merchant@upi',
                        'is_verified' => true,
                        'verified_at' => now(),
                        'paid_at' => now(),
                    ]);
                    $entitlementService->activateWithVerifiedPayment($pending, $payment, $owner);
                }

                QrCode::query()->updateOrCreate(
                    [
                        'business_id' => $business->id,
                        'type' => QrCodeType::Microsite->value,
                    ],
                    [
                        'code_token' => 'qr_'.Str::slug($business->slug, '_'),
                        'target_url' => route('business.public.show', $business->slug),
                        'label' => 'Storefront Microsite QR',
                        'is_active' => true,
                    ]
                );
            } elseif (! $business->activeSubscription()->exists()) {
                $entitlementService->activateFreePlan($business, $owner);
            }
        }
    }
}
