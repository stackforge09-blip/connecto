<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusinessStatus;
use App\Enums\VerificationStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBusinessRequest;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\ModerationCase;
use App\Models\Role;
use App\Models\Category;
use App\Models\City;
use App\Models\State;
use App\Models\User;
use App\Rules\IndianMobileNumber;
use App\Services\SubscriptionEntitlementService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class BusinessController extends Controller
{
    public function create(): View
    {
        Gate::authorize('access-admin-dashboard');

        return view('admin.businesses.create', [
            'owners' => User::query()->withRole(Role::BUSINESS_OWNER)->active()->orderBy('name')->get(['id', 'name', 'email']),
            'categories' => Category::query()->active()->ordered()->get(),
            'states' => State::query()->active()->ordered()->get(),
            'cities' => City::query()->active()->orderBy('name')->get(['id', 'state_id', 'name']),
        ]);
    }

    public function store(StoreBusinessRequest $request, SubscriptionEntitlementService $entitlementService): RedirectResponse
    {
        Gate::authorize('access-admin-dashboard');
        $data = $request->validated();
        $data['slug'] = $this->uniqueSlug($data['name']);
        $coverImagePath = $request->file('cover_image')?->store('businesses/covers', 'public');
        $owner = $data['owner_mode'] === 'existing'
            ? User::query()->withRole(Role::BUSINESS_OWNER)->active()->findOrFail($data['owner_id'])
            : null;
        $verification = VerificationStatus::from($data['verification_status']);

        $business = DB::transaction(function () use ($data, &$owner, $verification, $entitlementService, $request, $coverImagePath) {
            if ($data['owner_mode'] === 'new') {
                $owner = User::create([
                    'role_id' => Role::query()->where('slug', Role::BUSINESS_OWNER)->firstOrFail()->id,
                    'name' => $data['new_owner_name'],
                    'email' => strtolower($data['new_owner_email']),
                    'phone' => $data['new_owner_phone'],
                    'password' => Str::random(64),
                    'status' => UserStatus::Active,
                ]);
            }

            $business = Business::create([
                'owner_id' => $owner->id,
                'primary_category_id' => $data['primary_category_id'],
                'state_id' => $data['state_id'],
                'city_id' => $data['city_id'],
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'cover_image_path' => $coverImagePath,
                'primary_phone' => $data['primary_phone'],
                'whatsapp_number' => $data['whatsapp_number'] ?? null,
                'email' => $data['email'] ?? null,
                'website_url' => $data['website_url'] ?? null,
                'address_line_1' => $data['address_line_1'],
                'address_line_2' => $data['address_line_2'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'pincode' => $data['pincode'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'business_hours' => $data['business_hours'] ?? null,
                'average_rating' => $data['average_rating'] ?? 0,
                'status' => $verification === VerificationStatus::Verified ? BusinessStatus::Published : BusinessStatus::PendingReview,
                'verification_status' => $verification,
                'verified_at' => $verification === VerificationStatus::Verified ? now() : null,
            ]);
            $business->categories()->syncWithoutDetaching([$business->primary_category_id => ['is_primary' => true]]);
            $entitlementService->activateFreePlan($business, $request->user());
            AuditLog::record('admin.business.created', $business, $request->user(), null, ['owner_id' => $owner->id, 'verified' => $verification === VerificationStatus::Verified]);
            if ($data['owner_mode'] === 'new') {
                AuditLog::record('admin.business_owner.created', $owner, $request->user(), null, ['business_id' => $business->id]);
            }
            return $business;
        });

        if ($data['owner_mode'] === 'new') {
            event(new Registered($owner));
            Password::sendResetLink(['email' => $owner->email]);
        }

        return redirect()->route('admin.businesses.show', $business)->with('status', 'Business listing created successfully.');
    }
    public function index(Request $request): View
    {
        Gate::authorize('access-admin-dashboard');
        $query = Business::with(['owner', 'city', 'state', 'primaryCategory'])->latest();
        if ($request->filled('q')) $query->where(fn ($q) => $q->where('name', 'like', '%'.$request->q.'%')->orWhere('slug', $request->q)->orWhereHas('owner', fn ($owner) => $owner->where('email', 'like', '%'.$request->q.'%')));
        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->filled('verification_status')) $query->where('verification_status', $request->verification_status);
        return view('admin.businesses', ['businesses' => $query->paginate(20)->withQueryString()]);
    }

    public function edit(Business $business): View
    {
        Gate::authorize('access-admin-dashboard');

        return view('admin.businesses.edit', [
            'business' => $business,
            'categories' => Category::query()->active()->ordered()->get(),
            'states' => State::query()->active()->ordered()->get(),
            'cities' => City::query()->active()->orderBy('name')->get(['id', 'state_id', 'name']),
        ]);
    }

    public function update(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('access-admin-dashboard');

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'primary_category_id' => ['required', 'integer', 'exists:categories,id'],
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:180'],
            'pincode' => ['required', 'regex:/^[1-9]\\d{5}$/'],
            'primary_phone' => ['required', 'string', new IndianMobileNumber()],
            'whatsapp_number' => ['nullable', 'string', new IndianMobileNumber()],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'average_rating' => ['nullable', 'numeric', 'between:0,5'],
            'verification_status' => ['required', 'in:unverified,pending,verified,rejected'],
            'business_hours' => ['nullable', 'array'],
            'business_hours.*' => ['nullable', 'string', 'max:80'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $city = City::query()->findOrFail($data['city_id']);
        if ((int) $city->state_id !== (int) $data['state_id']) {
            return back()->withErrors(['city_id' => 'The selected city does not belong to the selected state.'])->withInput();
        }

        $old = $business->only([
            'name', 'description', 'primary_category_id', 'state_id', 'city_id', 'address_line_1',
            'address_line_2', 'landmark', 'pincode', 'primary_phone', 'whatsapp_number', 'email',
            'website_url', 'latitude', 'longitude', 'average_rating', 'verification_status', 'status',
        ]);
        $verification = VerificationStatus::from($data['verification_status']);
        $fields = collect($data)->except('cover_image', 'verification_status')->all();
        $fields['verification_status'] = $verification;
        if ($request->hasFile('cover_image')) {
            $fields['cover_image_path'] = $request->file('cover_image')->store('businesses/covers', 'public');
        }
        if ($verification === VerificationStatus::Verified) {
            $fields['status'] = BusinessStatus::Published;
            $fields['verified_at'] = $business->verified_at ?? now();
        } elseif ($verification === VerificationStatus::Rejected) {
            $fields['status'] = BusinessStatus::Draft;
            $fields['verified_at'] = null;
        } else {
            $fields['status'] = BusinessStatus::PendingReview;
            $fields['verified_at'] = null;
        }

        DB::transaction(function () use ($business, $fields, $request, $old): void {
            $business->update($fields);
            if ((int) $old['primary_category_id'] !== (int) $business->primary_category_id) {
                $business->categories()->updateExistingPivot($old['primary_category_id'], ['is_primary' => false]);
            }
            $business->categories()->syncWithoutDetaching([$business->primary_category_id => ['is_primary' => true]]);
            AuditLog::record('admin.business.updated', $business, $request->user(), $old, $business->only(array_keys($old)));
        });

        return redirect()->route('admin.businesses.show', $business)->with('status', 'Business listing updated successfully.');
    }

    public function show(Business $business): View
    {
        Gate::authorize('access-admin-dashboard');
        return view('admin.business-show', ['business' => $business->load(['owner', 'primaryCategory', 'city.state', 'locality', 'subscriptions.membershipPlan', 'moderationCases'])]);
    }

    public function destroy(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('access-admin-dashboard');

        $snapshot = [
            'name' => $business->name,
            'slug' => $business->slug,
            'owner_id' => $business->owner_id,
            'status' => $business->status->value,
            'verification_status' => $business->verification_status->value,
        ];

        $business->delete();
        AuditLog::record('admin.business.deleted', $business, $request->user(), $snapshot, ['deleted_at' => $business->deleted_at]);

        return redirect()->route('admin.businesses.index')->with('status', 'Business listing deleted.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('access-admin-dashboard');

        $data = $request->validate([
            'business_ids' => ['required', 'array', 'min:1', 'max:100'],
            'business_ids.*' => ['required', 'integer', 'distinct', 'exists:businesses,id'],
        ]);
        $businesses = Business::query()->whereIn('id', $data['business_ids'])->get();
        if ($businesses->count() !== count($data['business_ids'])) {
            return back()->withErrors(['business_ids' => 'One or more selected listings are no longer available.']);
        }

        DB::transaction(function () use ($businesses, $request): void {
            foreach ($businesses as $business) {
                $snapshot = [
                    'name' => $business->name,
                    'slug' => $business->slug,
                    'owner_id' => $business->owner_id,
                    'status' => $business->status->value,
                    'verification_status' => $business->verification_status->value,
                ];
                $business->delete();
                AuditLog::record('admin.business.deleted', $business, $request->user(), $snapshot, ['deleted_at' => $business->deleted_at]);
            }
        });

        return redirect()->route('admin.businesses.index')->with('status', $businesses->count().' business listing(s) deleted.');
    }

    public function toggleAvailability(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('access-admin-dashboard');

        if (! in_array($business->status, [BusinessStatus::Published, BusinessStatus::Suspended], true)) {
            return back()->withErrors(['status' => 'Only published or suspended listings can be activated or deactivated.']);
        }
        if ($business->status === BusinessStatus::Suspended && $business->verification_status !== VerificationStatus::Verified) {
            return back()->withErrors(['status' => 'Verify this listing before activating it.']);
        }

        $oldStatus = $business->status->value;
        $newStatus = $business->status === BusinessStatus::Published ? BusinessStatus::Suspended : BusinessStatus::Published;
        $business->forceFill(['status' => $newStatus])->save();
        AuditLog::record('admin.business.availability_changed', $business, $request->user(), ['status' => $oldStatus], ['status' => $newStatus->value]);

        return back()->with('status', $newStatus === BusinessStatus::Published ? 'Business listing activated.' : 'Business listing deactivated.');
    }

    public function moderate(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('access-admin-dashboard');
        $data = $request->validate(['action' => ['required', 'in:verify,reject,suspend,restore'], 'reason' => ['nullable', 'string', 'max:1000']]);
        $old = ['status' => $business->status->value, 'verification_status' => $business->verification_status->value];
        $fields = match ($data['action']) {
            'verify' => ['status' => BusinessStatus::Published, 'verification_status' => VerificationStatus::Verified, 'verified_at' => now()],
            'reject' => ['status' => BusinessStatus::Draft, 'verification_status' => VerificationStatus::Rejected],
            'suspend' => ['status' => BusinessStatus::Suspended],
            'restore' => ['status' => BusinessStatus::Published],
        };
        $business->forceFill($fields)->save();
        if (in_array($data['action'], ['reject', 'suspend'], true)) {
            ModerationCase::create(['moderatable_type' => $business->getMorphClass(), 'moderatable_id' => $business->id, 'reported_by' => $request->user()->id, 'reason' => $data['action'] === 'reject' ? 'verification_audit' : 'policy_violation', 'description' => $data['reason'], 'status' => 'resolved', 'decision' => $data['action'] === 'suspend' ? 'listing_suspended' : 'warning', 'decision_notes' => $data['reason'], 'resolved_at' => now()]);
        }
        AuditLog::record('admin.business.'.$data['action'], $business, $request->user(), $old, $business->only(['status', 'verification_status', 'verified_at']), ['reason' => $data['reason'] ?? null]);
        return back()->with('status', 'Business moderation action applied.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'business';
        $slug = $base;
        $suffix = 2;

        while (Business::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
