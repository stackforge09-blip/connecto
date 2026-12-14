<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusinessOnboardingStatus;
use App\Enums\BusinessStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BusinessOnboarding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BusinessOnboardingReviewController extends Controller
{
    public function approve(Request $request, BusinessOnboarding $onboarding): RedirectResponse
    {
        Gate::authorize('access-admin-dashboard');
        abort_unless($onboarding->business, 422, 'The onboarding has no listing to review.');
        $onboarding->business->forceFill(['status' => BusinessStatus::Published, 'verification_status' => VerificationStatus::Verified, 'verified_at' => now()])->save();
        $onboarding->forceFill(['status' => BusinessOnboardingStatus::Approved, 'reviewed_at' => now(), 'rejection_reason' => null])->save();
        AuditLog::record('business.onboarding.approved', $onboarding, $request->user(), null, ['business_id' => $onboarding->business_id]);
        return back()->with('status', 'Business listing approved and published.');
    }

    public function reject(Request $request, BusinessOnboarding $onboarding): RedirectResponse
    {
        Gate::authorize('access-admin-dashboard');
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        if ($onboarding->business) {
            $onboarding->business->forceFill(['status' => BusinessStatus::Draft, 'verification_status' => VerificationStatus::Rejected])->save();
        }
        $onboarding->forceFill(['status' => BusinessOnboardingStatus::Rejected, 'reviewed_at' => now(), 'rejection_reason' => $data['reason']])->save();
        AuditLog::record('business.onboarding.rejected', $onboarding, $request->user(), null, ['reason' => $data['reason']]);
        return back()->with('status', 'Business onboarding rejected with feedback.');
    }
}
