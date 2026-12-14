<?php

namespace App\Http\Controllers\Business;

use App\Enums\BusinessStatus;
use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Business\StoreBusinessRequest;
use App\Http\Requests\Business\UpdateBusinessRequest;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Inquiry;
use App\Models\Category;
use App\Models\City;
use App\Models\State;
use App\Services\SubscriptionEntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BusinessDashboardController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('access-business-dashboard');

        $businesses = $request->user()
            ->businesses()
            ->with(['primaryCategory', 'city', 'state', 'activeSubscription.membershipPlan'])
            ->latest()
            ->get();

        return view('business.dashboard', [
            'user' => $request->user(),
            'businesses' => $businesses,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Business::class);

        return view('business.create', [
            'categories' => Category::query()->active()->ordered()->get(),
            'states' => State::query()->active()->ordered()->get(),
            'cities' => City::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(
        StoreBusinessRequest $request,
        SubscriptionEntitlementService $entitlementService
    ): RedirectResponse {
        $validated = $request->validated();
        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug.'-'.Str::lower(Str::random(5));

        $business = Business::create([
            'owner_id' => $request->user()->id,
            'primary_category_id' => $validated['primary_category_id'],
            'state_id' => $validated['state_id'],
            'city_id' => $validated['city_id'],
            'name' => $validated['name'],
            'slug' => $slug,
            'tagline' => $validated['tagline'] ?? null,
            'description' => $validated['description'] ?? null,
            'primary_phone' => $validated['primary_phone'],
            'address_line_1' => $validated['address_line_1'],
            'pincode' => $validated['pincode'],
            'status' => BusinessStatus::Draft,
        ]);

        $business->categories()->syncWithoutDetaching([
            $validated['primary_category_id'] => ['is_primary' => true],
        ]);

        $entitlementService->activateFreePlan($business, $request->user());

        AuditLog::record('business.created', $business, $request->user(), null, [
            'name' => $business->name,
            'city_id' => $business->city_id,
        ]);

        return redirect()
            ->route('business.listings.show', $business)
            ->with('status', 'Business listing created on the Free plan.');
    }

    public function show(Business $business): View
    {
        Gate::authorize('view', $business);

        $business->load(['primaryCategory', 'state', 'city', 'activeSubscription.membershipPlan', 'inquiries']);

        return view('business.show', compact('business'));
    }

    public function edit(Business $business): View
    {
        Gate::authorize('update', $business);

        return view('business.edit', [
            'business' => $business,
            'categories' => Category::query()->active()->ordered()->get(),
            'states' => State::query()->active()->ordered()->get(),
            'cities' => City::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateBusinessRequest $request, Business $business): RedirectResponse
    {
        $validated = $request->validated();
        $oldValues = $business->only(['name', 'primary_phone', 'address_line_1', 'pincode']);

        $business->fill([
            'primary_category_id' => $validated['primary_category_id'],
            'state_id' => $validated['state_id'],
            'city_id' => $validated['city_id'],
            'name' => $validated['name'],
            'tagline' => $validated['tagline'] ?? null,
            'description' => $validated['description'] ?? null,
            'primary_phone' => $validated['primary_phone'],
            'address_line_1' => $validated['address_line_1'],
            'pincode' => $validated['pincode'],
        ])->save();

        AuditLog::record('business.updated', $business, $request->user(), $oldValues, $business->only(['name', 'primary_phone', 'address_line_1', 'pincode']));

        return redirect()
            ->route('business.listings.show', $business)
            ->with('status', 'Business listing updated successfully.');
    }

    public function destroy(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('delete', $business);

        $business->delete();

        AuditLog::record('business.deleted', $business, $request->user());

        return redirect()
            ->route('business.dashboard')
            ->with('status', 'Business listing archived.');
    }

    public function inquiries(Request $request, Business $business): View
    {
        Gate::authorize('manageInquiries', $business);

        $query = $business->inquiries()->recent();
        if ($request->filled('status') && in_array($request->string('status')->toString(), array_column(InquiryStatus::cases(), 'value'), true)) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('from')) $query->whereDate('created_at', '>=', $request->date('from'));
        if ($request->filled('to')) $query->whereDate('created_at', '<=', $request->date('to'));

        $inquiries = $query->paginate(15)->withQueryString();
        $stats = $business->inquiries()->selectRaw("count(*) as total, sum(status = 'new') as new_count, sum(status = 'contacted') as contacted_count, sum(status = 'converted') as converted_count")->first();

        return view('business.inquiries', compact('business', 'inquiries', 'stats'));
    }

    public function updateInquiry(Request $request, Business $business, Inquiry $inquiry): RedirectResponse
    {
        Gate::authorize('manageInquiries', $business);
        abort_unless((int) $inquiry->business_id === (int) $business->id, 404);
        $data = $request->validate(['status' => ['required', 'in:new,contacted,qualified,converted,closed'], 'owner_notes' => ['nullable', 'string', 'max:5000']]);
        $inquiry->update([...$data, 'responded_at' => $data['status'] === 'new' ? null : ($inquiry->responded_at ?: now())]);
        return back()->with('status', 'Lead updated.');
    }
}
