<?php

namespace App\Http\Controllers\Public;

use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Category;
use App\Services\UpiQrService;
use App\Services\SeoMetadataService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;

class BusinessProfileController extends Controller
{
    public function show(string $slug, SeoMetadataService $seoService, UpiQrService $upiQrService): View
    {
        $business = Business::query()
            ->select([
                'id',
                'owner_id',
                'primary_category_id',
                'state_id',
                'city_id',
                'locality_id',
                'name',
                'slug',
                'tagline',
                'description',
                'primary_phone',
                'secondary_phone',
                'whatsapp_number',
                'email',
                'website_url', 'logo_path', 'cover_image_path',
                'address_line_1',
                'address_line_2',
                'landmark',
                'pincode',
                'latitude',
                'longitude',
                'established_year',
                'business_hours',
                'microsite_slug',
                'microsite_settings',
                'upi_id',
                'upi_display_name',
                'digital_card_enabled',
                'status',
                'verification_status',
                'verified_at',
                'is_featured',
                'average_rating',
                'total_reviews',
            ])
            ->where('status', BusinessStatus::Published->value)
            ->where(fn ($q) => $q->where('slug', $slug)->orWhere('microsite_slug', $slug))
            ->with([
                'primaryCategory:id,parent_id,name,slug,icon_class',
                'categories:id,name,slug',
                'state:id,name,slug,iso_code',
                'city:id,state_id,name,slug',
                'locality:id,city_id,name,slug,pincode',
                'activeSubscription:id,business_id,active_business_id,membership_plan_id,status,ends_at',
                'activeSubscription.membershipPlan:id,code,name,is_paid,features',
                'activeSubscription.payments' => fn ($q) => $q
                    ->select(['id', 'subscription_id', 'status', 'is_verified', 'verified_at', 'total_paise'])
                    ->where('status', 'captured')
                    ->where('is_verified', true)
                    ->whereNotNull('verified_at'),
                'products' => fn ($q) => $q->available()->ordered()->select([
                    'id', 'business_id', 'name', 'slug', 'short_description', 'description', 'price_paise', 'compare_at_price_paise', 'unit', 'image_path', 'thumbnail_path', 'gallery_paths',
                ]),
                'services' => fn ($q) => $q->available()->ordered()->select([
                    'id', 'business_id', 'name', 'slug', 'short_description', 'description', 'price_paise', 'price_type', 'duration_minutes', 'image_path', 'thumbnail_path',
                ]),
                'qrCodes' => fn ($q) => $q->active()->select([
                    'id', 'business_id', 'code_token', 'type', 'target_url', 'label',
                ]),
            ])
            ->firstOrFail();

        $isPremiumEntitled = $business->hasValidPaidEntitlement();
        $seo = $seoService->forBusiness($business);

        $upiQr = $isPremiumEntitled ? $upiQrService->code($business) : null;
        return view('public.business', compact('business', 'isPremiumEntitled', 'seo', 'upiQr', 'upiQrService') + [
            // A Premium page is the owner's own space, so it never points visitors at competitors.
            'similar' => $isPremiumEntitled ? new Collection() : $this->similar($business),
        ]);
    }

    /** Up to four published businesses in the same city and the same category family. */
    private function similar(Business $business): Collection
    {
        if (! $business->city_id || ! $business->primaryCategory) {
            return new Collection();
        }

        $rootId = $business->primaryCategory->parent_id ?: $business->primaryCategory->id;
        $family = Category::query()->where('id', $rootId)->orWhere('parent_id', $rootId)->pluck('id');

        return Business::query()
            ->select(['id', 'primary_category_id', 'city_id', 'locality_id', 'name', 'slug', 'tagline', 'pincode', 'cover_image_path', 'logo_path', 'verification_status', 'average_rating', 'total_reviews'])
            ->published()
            ->where('city_id', $business->city_id)
            ->whereIn('primary_category_id', $family)
            ->whereKeyNot($business->id)
            ->with([
                'primaryCategory:id,name,slug,icon_class',
                'city:id,state_id,name,slug',
                'locality:id,city_id,name,slug,pincode',
                'activeSubscription:id,business_id,active_business_id,membership_plan_id,status,ends_at',
                'activeSubscription.membershipPlan:id,code,name,is_paid',
                'activeSubscription.payments' => fn ($q) => $q
                    ->select(['id', 'subscription_id', 'status', 'is_verified', 'verified_at', 'total_paise'])
                    ->where('status', 'captured')
                    ->where('is_verified', true)
                    ->whereNotNull('verified_at'),
            ])
            ->orderByRaw('primary_category_id = ? desc', [$business->primary_category_id])
            ->orderByDesc('average_rating')
            ->orderBy('id')
            ->limit(4)
            ->get();
    }
}
