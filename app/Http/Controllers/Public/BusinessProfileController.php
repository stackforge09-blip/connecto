<?php

namespace App\Http\Controllers\Public;

use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\UpiQrService;
use App\Services\SeoMetadataService;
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
                'primaryCategory:id,parent_id,name,slug',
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
        return view('public.business', compact('business', 'isPremiumEntitled', 'seo', 'upiQr', 'upiQrService'));
    }
}
