<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessOnboarding;
use App\Models\Inquiry;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\MembershipPlan;
use App\Enums\BusinessStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('access-admin-dashboard');

        $premiumPlanIds = MembershipPlan::where('is_paid', true)->pluck('id');
        $stats = [
            'users' => User::query()->count(),
            'active_users' => User::query()->active()->count(),
            'businesses' => Business::query()->count(),
            'free_listings' => Business::whereHas('activeSubscription.membershipPlan', fn ($q) => $q->where('is_paid', false))->count(),
            'premium_listings' => Business::whereHas('activeSubscription.membershipPlan', fn ($q) => $q->where('is_paid', true))->count(),
            'active_subscriptions' => Subscription::validNow()->count(),
            'expired_subscriptions' => Subscription::where('status', SubscriptionStatus::Expired)->count(),
            'pending_verification' => Business::whereIn('status', [BusinessStatus::PendingReview])->orWhere('verification_status', 'pending')->count(),
            'inquiries' => Inquiry::count(),
            'successful_payments' => Payment::verifiedCaptured()->count(),
            'failed_payments' => Payment::failed()->count(),
            'refunds' => Payment::where('status', PaymentStatus::Refunded)->count(),
            'renewals' => Subscription::whereNotNull('activated_at')->where('created_at', '>=', now()->subYear())->count(),
            'monthly_revenue_paise' => Payment::verifiedCaptured()->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total_paise'),
            'gross_revenue_paise' => Payment::verifiedCaptured()->sum('total_paise'),
            'refunds_paise' => Payment::where('status', PaymentStatus::Refunded)->sum('total_paise'),
            'audit_logs' => AuditLog::query()->count(),
        ];
        $stats['net_revenue_paise'] = max(0, $stats['gross_revenue_paise'] - $stats['refunds_paise']);

        $users = User::query()
            ->with('role')
            ->latest()
            ->limit(25)
            ->get();

        $recentAuditLogs = AuditLog::query()
            ->with('actor')
            ->recent()
            ->limit(20)
            ->get();

        $pendingOnboardings = BusinessOnboarding::query()->with(['user', 'business.city', 'membershipPlan'])->where('status', 'pending_verification')->latest('submitted_at')->limit(20)->get();

        return view('admin.dashboard', compact('stats', 'users', 'recentAuditLogs', 'pendingOnboardings'));
    }

    public function activateUser(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('activate', $user);

        $previousStatus = $user->status->value;

        $user->forceFill([
            'status' => UserStatus::Active,
            'suspended_at' => null,
            'suspended_reason' => null,
            'deactivated_at' => null,
        ])->save();

        AuditLog::record('account.activated', $user, $request->user(), ['status' => $previousStatus], [
            'status' => UserStatus::Active->value,
        ]);

        return back()->with('status', "Account [{$user->email}] has been activated.");
    }

    public function suspendUser(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('suspend', $user);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $previousStatus = $user->status->value;
        $reason = $validated['reason'] ?? 'Policy or security violation.';

        $user->forceFill([
            'status' => UserStatus::Suspended,
            'suspended_at' => now(),
            'suspended_reason' => $reason,
        ])->save();

        DB::table('sessions')->where('user_id', $user->id)->delete();

        AuditLog::record('account.suspended', $user, $request->user(), ['status' => $previousStatus], [
            'status' => UserStatus::Suspended->value,
            'reason' => $reason,
        ]);

        return back()->with('status', "Account [{$user->email}] has been suspended.");
    }

    public function deactivateUser(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('deactivate', $user);

        $previousStatus = $user->status->value;

        $user->forceFill([
            'status' => UserStatus::Inactive,
            'deactivated_at' => now(),
        ])->save();

        DB::table('sessions')->where('user_id', $user->id)->delete();

        AuditLog::record('account.deactivated', $user, $request->user(), ['status' => $previousStatus], [
            'status' => UserStatus::Inactive->value,
        ]);

        return back()->with('status', "Account [{$user->email}] has been deactivated.");
    }
}
