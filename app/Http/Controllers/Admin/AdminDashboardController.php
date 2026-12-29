<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusinessStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessOnboarding;
use App\Models\Inquiry;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('access-admin-dashboard');

        $currentMonth = now()->startOfMonth();
        $activity = $this->monthlyActivity($currentMonth);
        $listingCounts = Business::query()
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $listingStatuses = collect(BusinessStatus::cases())->mapWithKeys(
            fn (BusinessStatus $status) => [$status->value => (int) $listingCounts->get($status->value, 0)]
        );

        $stats = [
            'users' => User::query()->count(),
            'active_users' => User::query()->active()->count(),
            'businesses' => $listingStatuses->sum(),
            'free_listings' => Business::whereHas('activeSubscription.membershipPlan', fn ($q) => $q->where('is_paid', false))->count(),
            'premium_listings' => Business::whereHas('activeSubscription.membershipPlan', fn ($q) => $q->where('is_paid', true))->count(),
            'active_subscriptions' => Subscription::validNow()->count(),
            'expired_subscriptions' => Subscription::where('status', SubscriptionStatus::Expired)->count(),
            'pending_verification' => Business::where('status', BusinessStatus::PendingReview)->orWhere('verification_status', VerificationStatus::Pending)->count(),
            'inquiries' => Inquiry::count(),
            'successful_payments' => Payment::verifiedCaptured()->count(),
            'failed_payments' => Payment::failed()->count(),
            'refunds' => Payment::where('status', PaymentStatus::Refunded)->count(),
            'renewals' => Subscription::whereNotNull('activated_at')->where('created_at', '>=', now()->subYear())->count(),
            'monthly_revenue_paise' => $activity->last()['revenue_paise'],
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

        $pendingOnboardings = BusinessOnboarding::query()
            ->with(['user', 'business', 'membershipPlan'])
            ->where('status', 'pending_verification')
            ->latest('submitted_at')
            ->limit(20)
            ->get();

        // Dashboard content is rendered as a child Blade section, so it does not
        // inherit variables initialized inside the parent layout template.
        $siteName = PlatformSetting::getValue('platform.name', config('helpconnect.platform.name', 'HelpConnect'));
        $siteLogoPath = PlatformSetting::getValue('platform.logo_path');
        $siteLogoUrl = $siteLogoPath ? Storage::url($siteLogoPath) : asset('favicon.svg');

        return view('admin.dashboard', compact('stats', 'activity', 'listingStatuses', 'users', 'recentAuditLogs', 'pendingOnboardings', 'siteName', 'siteLogoPath', 'siteLogoUrl'));
    }

    private function monthlyActivity(CarbonInterface $currentMonth): Collection
    {
        $start = $currentMonth->copy()->subMonths(5);
        $end = $currentMonth->copy()->addMonth();

        $inquiries = Inquiry::query()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->selectRaw('DATE(created_at) AS activity_date, COUNT(*) AS total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'activity_date')
            ->groupBy(fn ($total, $date) => substr($date, 0, 7))
            ->map->sum();

        $revenue = Payment::verifiedCaptured()
            ->where('paid_at', '>=', $start)
            ->where('paid_at', '<', $end)
            ->selectRaw('DATE(paid_at) AS activity_date, SUM(total_paise) AS total')
            ->groupByRaw('DATE(paid_at)')
            ->pluck('total', 'activity_date')
            ->groupBy(fn ($total, $date) => substr($date, 0, 7))
            ->map->sum();

        return collect(range(0, 5))->map(function (int $offset) use ($start, $inquiries, $revenue): array {
            $month = $start->copy()->addMonths($offset);
            $key = $month->format('Y-m');

            return [
                'month' => $month,
                'inquiries' => (int) $inquiries->get($key, 0),
                'revenue_paise' => (int) $revenue->get($key, 0),
            ];
        });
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
