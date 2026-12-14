<?php

namespace App\Http\Controllers\Business;

use App\Enums\BusinessOnboardingStatus;
use App\Enums\BusinessStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Business\OnboardingStepRequest;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessOnboarding;
use App\Models\Category;
use App\Models\City;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\State;
use App\Services\SubscriptionEntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BusinessOnboardingController extends Controller
{
    public function start(Request $request): RedirectResponse
    {
        $draft = $request->user()->businessOnboardings()->whereIn('status', ['draft', 'rejected'])->latest()->first();
        if (! $draft) {
            $draft = $request->user()->businessOnboardings()->create([
                'status' => BusinessOnboardingStatus::Draft,
                'current_step' => 1,
                'payload' => ['owner_name' => $request->user()->name, 'owner_email' => $request->user()->email, 'owner_phone' => $request->user()->phone],
            ]);
        }
        return redirect()->route('business.onboarding.step', [$draft, $draft->current_step]);
    }

    public function step(Request $request, BusinessOnboarding $onboarding, int $step): View
    {
        $this->own($request, $onboarding);
        abort_unless($step >= 1 && $step <= 6, 404);
        abort_unless($onboarding->isEditable(), 403, 'This onboarding is no longer editable.');

        return view('business.onboarding.wizard', [
            'onboarding' => $onboarding,
            'step' => $step,
            'data' => $onboarding->payload ?? [],
            'categories' => Category::query()->active()->ordered()->get(),
            'states' => State::query()->active()->ordered()->get(),
            'cities' => City::query()->active()->orderBy('name')->get(),
            'plans' => MembershipPlan::query()->active()->ordered()->get(),
        ]);
    }

    public function save(OnboardingStepRequest $request, BusinessOnboarding $onboarding, int $step): RedirectResponse
    {
        $this->own($request, $onboarding);
        abort_unless($onboarding->isEditable(), 403, 'This onboarding is no longer editable.');

        $validated = $request->validated();
        foreach (['logo', 'cover_image'] as $media) {
            if ($request->hasFile($media)) $validated[$media.'_path'] = $request->file($media)->store('businesses', 'public');
        }
        unset($validated['logo'], $validated['cover_image'], $validated['business_hours_json']);
        $payload = array_merge($onboarding->payload ?? [], $validated);
        $plan = isset($payload['plan_code']) ? MembershipPlan::query()->where('code', $payload['plan_code'])->first() : null;

        $onboarding->forceFill([
            'payload' => $payload,
            'current_step' => max($onboarding->current_step, min(6, $step + 1)),
            'membership_plan_id' => $plan?->id,
            'status' => BusinessOnboardingStatus::Draft,
            'rejection_reason' => null,
        ])->save();

        if ($step === 1) {
            $request->user()->forceFill(['name' => $payload['owner_name'], 'phone' => $payload['owner_phone']])->save();
        }

        return ($step === 6 ? redirect()->route('business.onboarding.review', $onboarding) : redirect()->route('business.onboarding.step', [$onboarding, $step + 1]))
            ->with('status', 'Your progress has been saved.');
    }

    public function review(Request $request, BusinessOnboarding $onboarding): View
    {
        $this->own($request, $onboarding);
        return view('business.onboarding.review', ['onboarding' => $onboarding->load('membershipPlan', 'business.subscriptions.payments'), 'data' => $onboarding->payload ?? []]);
    }

    public function submit(Request $request, BusinessOnboarding $onboarding, SubscriptionEntitlementService $entitlements): RedirectResponse
    {
        $this->own($request, $onboarding);
        abort_unless($onboarding->isEditable(), 403, 'This onboarding has already been submitted.');
        $data = $onboarding->payload ?? [];
        foreach (['name', 'description', 'primary_category_id', 'state_id', 'city_id', 'pincode', 'address_line_1', 'primary_phone', 'plan_code'] as $required) {
            abort_if(blank($data[$required] ?? null), 422, "Missing onboarding field: {$required}");
        }

        $signals = $this->duplicateSignals($data, $onboarding);
        $business = DB::transaction(function () use ($request, $onboarding, $data, $entitlements) {
            $business = Business::create([
                'owner_id' => $request->user()->id,
                'primary_category_id' => $data['primary_category_id'],
                'state_id' => $data['state_id'], 'city_id' => $data['city_id'], 'locality_id' => $data['locality_id'] ?? null,
                'name' => $data['name'], 'slug' => $this->uniqueSlug($data['name']), 'tagline' => $data['tagline'] ?? null,
                'description' => $data['description'], 'primary_phone' => $data['primary_phone'], 'whatsapp_number' => $data['whatsapp_number'] ?? null,
                'email' => $data['email'] ?? null, 'website_url' => $data['website_url'] ?? null, 'address_line_1' => $data['address_line_1'],
                'logo_path' => $data['logo_path'] ?? null, 'cover_image_path' => $data['cover_image_path'] ?? null,
                'address_line_2' => $data['address_line_2'] ?? null, 'landmark' => $data['landmark'] ?? null, 'pincode' => $data['pincode'],
                'latitude' => $data['latitude'] ?? null, 'longitude' => $data['longitude'] ?? null, 'business_hours' => $data['business_hours'] ?? null,
                'microsite_slug' => $data['microsite_slug'] ?? null, 'upi_id' => $data['upi_id'] ?? null, 'upi_display_name' => $data['upi_display_name'] ?? null,
                'digital_card_enabled' => (bool) ($data['digital_card_enabled'] ?? false), 'status' => BusinessStatus::PendingReview, 'verification_status' => VerificationStatus::Pending,
            ]);
            $categoryIds = array_unique(array_merge([$data['primary_category_id']], $data['additional_category_ids'] ?? []));
            $business->categories()->sync(collect($categoryIds)->mapWithKeys(fn ($id) => [$id => ['is_primary' => (int) $id === (int) $data['primary_category_id']]])->all());
            $plan = MembershipPlan::query()->where('code', $data['plan_code'])->firstOrFail();
            if ($plan->is_paid) {
                $subscription = $entitlements->createPendingPaidSubscription($business, $plan);
                Payment::create(['business_id' => $business->id, 'subscription_id' => $subscription->id, 'user_id' => $request->user()->id, 'gateway' => 'pending', 'idempotency_key' => 'onboarding-'.$onboarding->id, 'amount_paise' => $plan->price_paise, 'total_paise' => $plan->price_paise, 'currency' => $plan->currency, 'status' => 'pending']);
            } else {
                $entitlements->activateFreePlan($business, $request->user());
            }
            return $business;
        });

        $onboarding->forceFill(['business_id' => $business->id, 'membership_plan_id' => $business->subscriptions()->latest()->value('membership_plan_id'), 'status' => BusinessOnboardingStatus::PendingVerification, 'duplicate_signals' => $signals, 'submitted_at' => now(), 'current_step' => 7])->save();
        AuditLog::record('business.onboarding.pending_verification', $onboarding, $request->user(), null, ['business_id' => $business->id, 'duplicate_signal_count' => count($signals)]);
        return redirect()->route('business.onboarding.review', $onboarding)->with('status', 'Listing submitted for verification.');
    }

    private function own(Request $request, BusinessOnboarding $onboarding): void { abort_unless($onboarding->user_id === $request->user()->id, 403); }
    private function uniqueSlug(string $name): string { $base = Str::slug($name) ?: 'business'; do { $slug = $base.'-'.Str::lower(Str::random(5)); } while (Business::withTrashed()->where('slug', $slug)->exists()); return $slug; }
    private function duplicateSignals(array $data, BusinessOnboarding $onboarding): array
    {
        return Business::query()->where(function ($q) use ($data) { $q->where(function ($q) use ($data) { $q->whereRaw('LOWER(name) = ?', [strtolower($data['name'])])->where('city_id', $data['city_id']); })->orWhere('primary_phone', $data['primary_phone'])->orWhere(function ($q) use ($data) { $q->where('address_line_1', $data['address_line_1'])->where('pincode', $data['pincode']); }); })->get()->map(fn ($b) => ['business_id' => $b->id, 'name' => $b->name, 'reasons' => array_values(array_filter(['name_and_city' => strtolower($b->name) === strtolower($data['name']) && (int) $b->city_id === (int) $data['city_id'], 'phone' => (string) $b->primary_phone === (string) $data['primary_phone'], 'address' => $b->address_line_1 === $data['address_line_1'] && $b->pincode === $data['pincode']]))])->all(); }
}
