<?php

use App\Enums\BusinessStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\Subscription;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * InnoDB FULLTEXT indexes only see committed rows, so commit out of RefreshDatabase's transaction.
 * RefreshDatabase detects this and re-migrates before the next test.
 */
function seedForFullTextSearch(): void
{
    test()->seed(DatabaseSeeder::class);
    DB::commit();
}

test('search engine supports business name, category, service, city, locality, pincode, and combined filters', function () {
    seedForFullTextSearch();

    // Search by business name
    $this->get('/search?q=Dakshin')
        ->assertStatus(200)
        ->assertSee('Dakshin Spice Kitchen')
        ->assertDontSee('CoolBreeze AC');

    // Search by service name
    $this->get('/search?q=Foam+Jet')
        ->assertStatus(200)
        ->assertSee('CoolBreeze AC &amp; Appliance Care', false)
        ->assertDontSee('Dakshin Spice Kitchen');

    // Search by 6-digit Indian pincode
    $this->get('/search?pincode=560034')
        ->assertStatus(200)
        ->assertSee('SmileCraft Dental &amp; Implant Studio', false)
        ->assertDontSee('Dakshin Spice Kitchen');

    // Search by keyword pincode
    $this->get('/search?q=400053')
        ->assertStatus(200)
        ->assertSee('Dakshin Spice Kitchen');

    // Combined filter: city + category (hierarchy)
    $this->get('/search?city=bengaluru&category=healthcare-clinics')
        ->assertStatus(200)
        ->assertSee('SmileCraft Dental &amp; Implant Studio', false)
        ->assertDontSee('Rajdhani Tax');

    // Combined filter: locality + category
    $this->get('/search?city=mumbai&locality=andheri-west&category=restaurants-food')
        ->assertStatus(200)
        ->assertSee('Dakshin Spice Kitchen');

    // Verified filter excludes unverified Deccan Auto Works
    $this->get('/search?verified=1&city=new-delhi')
        ->assertStatus(200)
        ->assertSee('Rajdhani Tax &amp; GST Associates', false);
    $this->get('/search?city=hyderabad')
        ->assertStatus(200)
        ->assertSee('Deccan Auto Works');
    $this->get('/search?verified=1&city=hyderabad')
        ->assertStatus(200)
        ->assertDontSee('Deccan Auto Works');

    // Premium filter excludes free Rajdhani Tax and includes verified paid Dakshin Spice Kitchen
    $this->get('/search?premium=1')
        ->assertStatus(200)
        ->assertSee('Dakshin Spice Kitchen');
    $this->get('/search?premium=1&city=new-delhi')
        ->assertStatus(200)
        ->assertDontSee('Rajdhani Tax &amp; GST Associates', false);
});

test('business with unverified or failed payment never appears in premium search results', function () {
    $this->seed(DatabaseSeeder::class);

    $premiumPlan = MembershipPlan::query()->where('code', MembershipPlan::PREMIUM_ANNUAL_CODE)->firstOrFail();
    $city = City::query()->where('slug', 'mumbai')->firstOrFail();
    $category = Category::query()->where('slug', 'electricians')->firstOrFail();

    $unpaidBiz = Business::factory()->create([
        'primary_category_id' => $category->id,
        'state_id' => $city->state_id,
        'city_id' => $city->id,
        'name' => 'Unpaid Spark Electricians',
        'status' => BusinessStatus::Published,
    ]);

    $pendingSub = Subscription::create([
        'business_id' => $unpaidBiz->id,
        'membership_plan_id' => $premiumPlan->id,
        'status' => SubscriptionStatus::Pending,
        'active_business_id' => null,
        'amount_paise' => 9900,
        'currency' => 'INR',
    ]);

    Payment::factory()->failed()->create([
        'business_id' => $unpaidBiz->id,
        'subscription_id' => $pendingSub->id,
        'user_id' => $unpaidBiz->owner_id,
        'amount_paise' => 9900,
        'total_paise' => 9900,
        'status' => PaymentStatus::Failed,
    ]);

    $this->get('/search?premium=1&city=mumbai')
        ->assertStatus(200)
        ->assertSee('Dakshin Spice Kitchen')
        ->assertDontSee('Unpaid Spark Electricians');
});

test('proximity search requires explicit location consent and does not expose user coordinates', function () {
    $this->seed(DatabaseSeeder::class);

    // Without consent: lat/lng ignored, nearest sort not applied, raw coords absent from HTML
    $noConsent = $this->get('/search?location_consent=0&lat=19.136400&lng=72.829600&sort=nearest');
    $noConsent->assertStatus(200)
        ->assertDontSee('19.136400')
        ->assertDontSee('72.829600')
        ->assertDontSee('Within 1 km');

    // With explicit consent near Andheri West, Mumbai (19.1364, 72.8296)
    $withConsent = $this->get('/search?location_consent=1&lat=19.136400&lng=72.829600&radius_km=15&sort=nearest');
    $withConsent->assertStatus(200)
        ->assertSee('Dakshin Spice Kitchen')
        ->assertSee('Within 1 km')
        ->assertDontSee('SmileCraft Dental')
        ->assertDontSee('19.136400')
        ->assertDontSee('72.829600');
});

test('debounced search suggestions endpoint returns structured json and enforces rate limiting', function () {
    seedForFullTextSearch();

    $this->getJson('/search/suggestions?q=Dak')
        ->assertStatus(200)
        ->assertJsonPath('query', 'Dak')
        ->assertJsonPath('groups.businesses.0.label', 'Dakshin Spice Kitchen');

    for ($i = 0; $i < 29; $i++) {
        $this->getJson('/search/suggestions?q=Mu');
    }

    $this->getJson('/search/suggestions?q=Mu')->assertStatus(429);
});
