<?php

namespace Tests\Feature;

use App\Enums\BusinessStatus;
use App\Enums\PaymentStatus;
use App\Enums\VerificationStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\Inquiry;
use App\Models\Payment;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_access_admin_dashboard(): void
    {
        $owner = User::factory()->businessOwner()->create();
        $this->actingAs($owner)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.dashboard'))->assertOk();
    }

    public function test_admin_can_moderate_business_and_audit_the_change(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $business = Business::factory()->create(['status' => BusinessStatus::PendingReview, 'verification_status' => VerificationStatus::Pending]);
        $this->actingAs($admin)->patch(route('admin.businesses.moderate', $business), ['action' => 'reject', 'reason' => 'Needs proof of address'])->assertRedirect();
        $this->assertDatabaseHas('businesses', ['id' => $business->id, 'status' => 'draft', 'verification_status' => 'rejected']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'admin.business.reject']);
    }

    public function test_category_delete_is_protected_when_business_relationship_exists(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $category = Category::factory()->create();
        Business::factory()->create(['primary_category_id' => $category->id]);
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))->assertSessionHasErrors('category');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_dashboard_revenue_uses_captured_payments_and_refunds(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $business = Business::factory()->create();
        $plan = MembershipPlan::factory()->premium()->create();
        $subscription = Subscription::factory()->create(['business_id' => $business->id, 'membership_plan_id' => $plan->id]);
        Payment::factory()->verifiedCaptured()->create(['business_id' => $business->id, 'subscription_id' => $subscription->id, 'total_paise' => 9900]);
        Payment::factory()->create(['business_id' => $business->id, 'subscription_id' => $subscription->id, 'status' => PaymentStatus::Refunded, 'total_paise' => 2000]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('₹99.00')->assertSee('₹79.00');
    }

    public function test_monthly_charts_include_empty_months_and_use_verified_captures_across_years(): void
    {
        $this->travelTo(Carbon::parse('2026-01-15 12:00:00'), function (): void {
            $admin = User::factory()->superAdmin()->create();
            $business = Business::factory()->create();
            $subscription = Subscription::factory()->for($business)->create();

            foreach (['2025-07-31 23:59:59', '2025-12-01 00:00:00', '2025-12-31 23:59:59', '2026-01-01 00:00:00'] as $submittedAt) {
                Inquiry::factory()->for($business)->create(['created_at' => $submittedAt]);
            }

            $payments = Payment::factory()->for($business)->for($subscription);
            $payments->verifiedCaptured()->create(['paid_at' => '2025-12-31 23:59:59', 'total_paise' => 9900]);
            $payments->verifiedCaptured()->create(['paid_at' => '2026-01-01 00:00:00', 'total_paise' => 4500]);
            $payments->create(['paid_at' => '2026-01-01 00:00:00', 'total_paise' => 5000]);

            $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertViewHas('activity', function ($activity): bool {
                return $activity->mapWithKeys(fn ($point) => [
                    $point['month']->format('Y-m') => [$point['inquiries'], $point['revenue_paise']],
                ])->all() === [
                    '2025-08' => [0, 0],
                    '2025-09' => [0, 0],
                    '2025-10' => [0, 0],
                    '2025-11' => [0, 0],
                    '2025-12' => [2, 9900],
                    '2026-01' => [1, 4500],
                ];
            });
        });
    }
}
