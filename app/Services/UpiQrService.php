<?php

namespace App\Services;

use App\Enums\QrCodeType;
use App\Models\Business;
use App\Models\QrCode;
use Illuminate\Support\Str;

class UpiQrService
{
    public function uri(Business $business): ?string
    {
        if (! $business->upi_id) return null;
        return 'upi://pay?'.http_build_query(['pa' => $business->upi_id, 'pn' => $business->upi_display_name ?: $business->name, 'cu' => 'INR'], '', '&', PHP_QUERY_RFC3986);
    }

    public function code(Business $business): ?QrCode
    {
        $uri = $this->uri($business); if (! $uri) return null;
        return $business->qrCodes()->updateOrCreate(['type' => QrCodeType::UpiPayment], ['code_token' => (string) Str::uuid(), 'target_url' => $uri, 'upi_uri' => $uri, 'label' => 'Pay '.$business->name, 'is_active' => true]);
    }

    public function imageUrl(string $uri): string
    {
        return 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&format=svg&data='.rawurlencode($uri);
    }
}
