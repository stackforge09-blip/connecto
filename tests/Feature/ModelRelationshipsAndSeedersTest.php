<?php

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessVerification;
use App\Models\Category;
use App\Models\City;
use App\Models\Inquiry;
use App\Models\Locality;
use App\Models\MembershipPlan;
use App\Models\ModerationCase;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\QrCode;
use App\Models\Role;
use App\Models\Service;
use App\Models\State;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('database seeder populates roles, users, plans, geography, categories, and settings idempotently', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Role::query()->count())->toBe(3)
        ->and(User::withRole(Role::SUPER_ADMIN)->count())->toBe(1)
        ->and(User::withRole(Role::BUSINESS_OWNER)->count())->toBe(1)
        ->and(User::withRole(Role::PUBLIC_VISITOR)->count())->toBe(1)
        ->and(State::query()->count())->toBe(36)
        ->and(City::query()->count())->toBeGreaterThanOrEqual(50)
        ->and(Locality::query()->count())->toBeGreaterThanOrEqual(20)
        ->and(Category::root()->count())->toBe(10)
        ->and(Category::query()->count())->toBeGreaterThan(30);

    $freePlan = MembershipPlan::query()->where('code', MembershipPlan::FREE_CODE)->firstOrFail();
    $premiumPlan = MembershipPlan::query()->where('code', MembershipPlan::PREMIUM_ANNUAL_CODE)->firstOrFail();

    expect($freePlan->price_paise)->toBe(0)
        ->and($freePlan->formattedPrice())->toBe('₹0')
        ->and($premiumPlan->price_paise)->toBe(9900)
        ->and($premiumPlan->formattedPrice())->toBe('₹99')
        ->and(PlatformSetting::getValue('membership.premium_price_paise'))->toBe(9900);
});

test('all domain model relationships and indian phone cast resolve correctly', function () {
    $superAdmin = User::factory()->superAdmin()->create(['phone' => '9876543210']);
    $owner = User::factory()->businessOwner()->create(['phone' => '09820112233']);
    $visitor = User::factory()->publicVisitor()->create(['phone' => '+91 98112 23344']);

    expect($superAdmin->phone)->toBe('+919876543210')
        ->and($owner->phone)->toBe('+919820112233')
        ->and($visitor->phone)->toBe('+919811223344')
        ->and($superAdmin->isSuperAdmin())->toBeTrue()
        ->and($owner->isBusinessOwner())->toBeTrue()
        ->and($visitor->isPublicVisitor())->toBeTrue();

    $state = State::factory()->create();
    $city = City::factory()->create(['state_id' => $state->id]);
    $locality = Locality::factory()->create(['city_id' => $city->id]);
    $rootCategory = Category::factory()->create();
    $subCategory = Category::factory()->create(['parent_id' => $rootCategory->id]);

    $business = Business::factory()->create([
        'owner_id' => $owner->id,
        'primary_category_id' => $subCategory->id,
        'state_id' => $state->id,
        'city_id' => $city->id,
        'locality_id' => $locality->id,
    ]);
    $business->categories()->attach($subCategory->id, ['is_primary' => true]);

    $plan = MembershipPlan::factory()->free()->create();
    $subscription = Subscription::factory()->activeFree()->create([
        'business_id' => $business->id,
        'membership_plan_id' => $plan->id,
    ]);
    $payment = Payment::factory()->verifiedCaptured()->create([
        'business_id' => $business->id,
        'subscription_id' => $subscription->id,
        'user_id' => $owner->id,
        'amount_paise' => 0,
        'total_paise' => 0,
    ]);

    $product = Product::factory()->create(['business_id' => $business->id, 'category_id' => $subCategory->id]);
    $service = Service::factory()->create(['business_id' => $business->id, 'category_id' => $subCategory->id]);
    $qrCode = QrCode::factory()->create(['business_id' => $business->id]);
    $inquiry = Inquiry::factory()->create([
        'business_id' => $business->id,
        'user_id' => $visitor->id,
        'product_id' => $product->id,
        'service_id' => $service->id,
    ]);
    $verification = BusinessVerification::factory()->create([
        'business_id' => $business->id,
        'submitted_by' => $owner->id,
        'reviewed_by' => $superAdmin->id,
    ]);
    $moderationCase = ModerationCase::factory()->create([
        'moderatable_type' => Business::class,
        'moderatable_id' => $business->id,
        'reported_by' => $visitor->id,
        'assigned_to' => $superAdmin->id,
    ]);
    $auditLog = AuditLog::record('business.created', $business, $owner);

    expect($business->owner->is($owner))->toBeTrue()
        ->and($business->state->is($state))->toBeTrue()
        ->and($business->city->is($city))->toBeTrue()
        ->and($business->locality->is($locality))->toBeTrue()
        ->and($business->primaryCategory->is($subCategory))->toBeTrue()
        ->and($business->categories)->toHaveCount(1)
        ->and($business->activeSubscription->is($subscription))->toBeTrue()
        ->and($subscription->payments->first()->is($payment))->toBeTrue()
        ->and($business->products->first()->is($product))->toBeTrue()
        ->and($business->services->first()->is($service))->toBeTrue()
        ->and($business->qrCodes->first()->is($qrCode))->toBeTrue()
        ->and($business->inquiries->first()->is($inquiry))->toBeTrue()
        ->and($business->verifications->first()->is($verification))->toBeTrue()
        ->and($business->moderationCases->first()->is($moderationCase))->toBeTrue()
        ->and($business->auditLogs->first()->is($auditLog))->toBeTrue()
        ->and($subCategory->parent->is($rootCategory))->toBeTrue();
});
