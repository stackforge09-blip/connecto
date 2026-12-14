<?php

namespace Database\Factories;

use App\Enums\QrCodeType;
use App\Models\Business;
use App\Models\QrCode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<QrCode>
 */
class QrCodeFactory extends Factory
{
    public function definition(): array
    {
        $token = Str::random(32);

        return [
            'business_id' => Business::factory(),
            'code_token' => $token,
            'type' => QrCodeType::Microsite,
            'target_url' => 'https://helpconnect.in/qr/'.$token,
            'upi_uri' => null,
            'label' => 'Storefront QR',
            'svg_path' => null,
            'scan_count' => 0,
            'last_scanned_at' => null,
            'is_active' => true,
        ];
    }
}
