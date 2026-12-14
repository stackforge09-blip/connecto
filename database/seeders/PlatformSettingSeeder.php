<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class PlatformSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'group' => 'platform',
                'key' => 'platform.name',
                'value' => config('helpconnect.platform.name'),
                'value_type' => 'string',
                'description' => 'Public platform display name.',
                'is_public' => true,
            ],
            [
                'group' => 'platform',
                'key' => 'platform.support_email',
                'value' => config('helpconnect.platform.support_email'),
                'value_type' => 'string',
                'description' => 'Support email address for business owners and visitors.',
                'is_public' => true,
            ],
            [
                'group' => 'platform',
                'key' => 'platform.support_phone',
                'value' => config('helpconnect.platform.support_phone'),
                'value_type' => 'string',
                'description' => 'Support helpline phone number in E.164 Indian format.',
                'is_public' => true,
            ],
            [
                'group' => 'membership',
                'key' => 'membership.free_price_paise',
                'value' => (string) config('helpconnect.membership.plans.free.price_paise'),
                'value_type' => 'integer',
                'description' => 'Free membership plan price in integer paise (0 = ₹0).',
                'is_public' => true,
            ],
            [
                'group' => 'membership',
                'key' => 'membership.premium_price_paise',
                'value' => (string) config('helpconnect.membership.plans.premium_annual.price_paise'),
                'value_type' => 'integer',
                'description' => 'Premium annual membership price in integer paise (9900 = ₹99/year).',
                'is_public' => true,
            ],
            [
                'group' => 'membership',
                'key' => 'membership.premium_duration_days',
                'value' => (string) config('helpconnect.membership.plans.premium_annual.duration_days'),
                'value_type' => 'integer',
                'description' => 'Duration of annual premium entitlement in days.',
                'is_public' => true,
            ],
            [
                'group' => 'verification',
                'key' => 'verification.require_document_for_badge',
                'value' => config('helpconnect.verification.require_document_for_verified_badge') ? 'true' : 'false',
                'value_type' => 'boolean',
                'description' => 'Whether a verified business document is required before awarding verified badge.',
                'is_public' => false,
            ],
        ];

        foreach ($settings as $setting) {
            PlatformSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
