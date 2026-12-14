<?php

use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use App\Models\Inquiry;
use App\Models\MembershipPlan;
use App\Models\Product;
use App\Models\QrCode;
use App\Models\Service;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('role middlewares and gates enforce strict separation across all three roles', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $businessOwner = User::factory()->businessOwner()->create();
    $publicVisitor = User::factory()->publicVisitor()->create();

    // Guest is redirected to login
    $this->get('/account/profile')->assertRedirect(route('login'));
    $this->get('/business/dashboard')->assertRedirect(route('login'));
    $this->get('/admin/dashboard')->assertRedirect(route('login'));

    // Super Admin access
    $this->actingAs($superAdmin)->get('/admin/dashboard')->assertStatus(200);
    $this->actingAs($superAdmin)->get('/business/dashboard')->assertStatus(403);
    $this->actingAs($superAdmin)->get('/account/profile')->assertStatus(200);

    // Business Owner access
    $this->actingAs($businessOwner)->get('/business/dashboard')->assertStatus(200);
    $this->actingAs($businessOwner)->get('/admin/dashboard')->assertStatus(403);
    $this->actingAs($businessOwner)->get('/account/profile')->assertStatus(200);

    // Public Visitor access
    $this->actingAs($publicVisitor)->get('/account/profile')->assertStatus(200);
    $this->actingAs($publicVisitor)->get('/business/dashboard')->assertStatus(403);
    $this->actingAs($publicVisitor)->get('/admin/dashboard')->assertStatus(403);

    // Gates verification
    expect(Gate::forUser($superAdmin)->allows('access-admin-dashboard'))->toBeTrue()
        ->and(Gate::forUser($superAdmin)->allows('access-business-dashboard'))->toBeFalse()
        ->and(Gate::forUser($businessOwner)->allows('access-business-dashboard'))->toBeTrue()
        ->and(Gate::forUser($businessOwner)->allows('access-admin-dashboard'))->toBeFalse()
        ->and(Gate::forUser($publicVisitor)->allows('access-admin-dashboard'))->toBeFalse()
        ->and(Gate::forUser($publicVisitor)->allows('access-business-dashboard'))->toBeFalse();
});

test('business owner can manage own listings and is blocked from accessing or modifying another owners records', function () {
    MembershipPlan::factory()->free()->create();
    $state = State::factory()->create();
    $city = City::factory()->create(['state_id' => $state->id]);
    $category = Category::factory()->create();

    $ownerA = User::factory()->businessOwner()->create();
    $ownerB = User::factory()->businessOwner()->create();

    $businessA = Business::factory()->create([
        'owner_id' => $ownerA->id,
        'primary_category_id' => $category->id,
        'state_id' => $state->id,
        'city_id' => $city->id,
        'name' => 'Owner A Store',
    ]);

    $businessB = Business::factory()->create([
        'owner_id' => $ownerB->id,
        'primary_category_id' => $category->id,
        'state_id' => $state->id,
        'city_id' => $city->id,
        'name' => 'Owner B Store',
    ]);

    $productB = Product::factory()->create(['business_id' => $businessB->id, 'category_id' => $category->id]);
    $serviceB = Service::factory()->create(['business_id' => $businessB->id, 'category_id' => $category->id]);
    $qrB = QrCode::factory()->create(['business_id' => $businessB->id]);
    $inquiryB = Inquiry::factory()->create(['business_id' => $businessB->id]);

    // Owner A can create and manage own business
    $this->actingAs($ownerA)->post('/business/listings', [
        'name' => 'Owner A Second Venture',
        'tagline' => 'Trusted local shop',
        'primary_category_id' => $category->id,
        'state_id' => $state->id,
        'city_id' => $city->id,
        'primary_phone' => '9820112233',
        'address_line_1' => '12 MG Road',
        'pincode' => '400001',
    ])->assertRedirect();

    $this->actingAs($ownerA)->get("/business/listings/{$businessA->id}")->assertStatus(200);
    $this->actingAs($ownerA)->patch("/business/listings/{$businessA->id}", [
        'name' => 'Owner A Store Updated',
        'primary_category_id' => $category->id,
        'state_id' => $state->id,
        'city_id' => $city->id,
        'primary_phone' => '9820112244',
        'address_line_1' => '14 MG Road',
        'pincode' => '400001',
    ])->assertRedirect(route('business.listings.show', $businessA));

    // Owner A is blocked from Owner B's business across every action
    $this->actingAs($ownerA)->get("/business/listings/{$businessB->id}")->assertStatus(403);
    $this->actingAs($ownerA)->get("/business/listings/{$businessB->id}/edit")->assertStatus(403);
    $this->actingAs($ownerA)->patch("/business/listings/{$businessB->id}", [
        'name' => 'Hijacked Name',
        'primary_category_id' => $category->id,
        'state_id' => $state->id,
        'city_id' => $city->id,
        'primary_phone' => '9820112299',
        'address_line_1' => 'Hijacked',
        'pincode' => '400001',
    ])->assertStatus(403);
    $this->actingAs($ownerA)->delete("/business/listings/{$businessB->id}")->assertStatus(403);
    $this->actingAs($ownerA)->get("/business/listings/{$businessB->id}/inquiries")->assertStatus(403);

    expect($businessB->fresh()->name)->toBe('Owner B Store')
        ->and(AuditLog::query()->forEvent('security.cross_business_access_denied')->where('actor_id', $ownerA->id)->count())->toBe(5);

    // Policies also reject cross-owner access on child business entities
    expect(Gate::forUser($ownerA)->allows('update', $businessB))->toBeFalse()
        ->and(Gate::forUser($ownerA)->allows('update', $productB))->toBeFalse()
        ->and(Gate::forUser($ownerA)->allows('update', $serviceB))->toBeFalse()
        ->and(Gate::forUser($ownerA)->allows('update', $qrB))->toBeFalse()
        ->and(Gate::forUser($ownerA)->allows('update', $inquiryB))->toBeFalse();
});

test('suspended and deactivated accounts cannot login or retain active sessions, and super admin can manage lifecycle', function () {
    $superAdmin = User::factory()->superAdmin()->create();
    $owner = User::factory()->businessOwner()->create([
        'email' => 'lifecycle.owner@helpconnect.in',
        'password' => Hash::make('OwnerPass@2026'),
    ]);

    // Non-admin cannot suspend or activate accounts
    $this->actingAs($owner)
        ->post("/admin/users/{$superAdmin->id}/suspend")
        ->assertStatus(403);

    // Super Admin suspends owner
    $this->actingAs($superAdmin)
        ->post("/admin/users/{$owner->id}/suspend", ['reason' => 'Fake GST document'])
        ->assertRedirect();

    $owner->refresh();
    expect($owner->status)->toBe(UserStatus::Suspended)
        ->and($owner->suspended_reason)->toBe('Fake GST document')
        ->and(AuditLog::query()->forEvent('account.suspended')->where('auditable_id', $owner->id)->exists())->toBeTrue();

    // Suspended owner cannot log in (as guest)
    $this->post('/logout');
    $this->post('/login', [
        'email' => 'lifecycle.owner@helpconnect.in',
        'password' => 'OwnerPass@2026',
    ])->assertSessionHasErrors('email');
    $this->assertGuest();
    expect(AuditLog::query()->forEvent('auth.login_blocked_status')->where('actor_id', $owner->id)->exists())->toBeTrue();

    // Active session for a newly suspended user is terminated by middleware
    $this->actingAs($owner)
        ->get('/business/dashboard')
        ->assertRedirect(route('login'));
    $this->assertGuest();
    expect(AuditLog::query()->forEvent('security.session_terminated_inactive')->where('actor_id', $owner->id)->exists())->toBeTrue();

    // Super Admin reactivates owner
    $this->actingAs($superAdmin)
        ->post("/admin/users/{$owner->id}/activate")
        ->assertRedirect();

    expect($owner->fresh()->status)->toBe(UserStatus::Active)
        ->and($owner->fresh()->suspended_reason)->toBeNull()
        ->and(AuditLog::query()->forEvent('account.activated')->where('auditable_id', $owner->id)->exists())->toBeTrue();

    // Reactivated owner can access dashboard again
    $this->actingAs($owner->fresh())
        ->get('/business/dashboard')
        ->assertStatus(200);
});
