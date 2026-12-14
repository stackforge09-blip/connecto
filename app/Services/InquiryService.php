<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Support\IndianPhone;

class InquiryService
{
    public function create(Business $business, array $data, Request $request): Inquiry
    {
        return DB::transaction(function () use ($business, $data, $request) {
            $phone = IndianPhone::normalize((string) $data['sender_phone']);
            $fingerprint = hash('sha256', implode('|', [
                $business->id, strtolower(trim($phone)),
                strtolower(trim((string) ($data['subject'] ?? ''))), strtolower(trim((string) ($data['message'] ?? ''))),
            ]));

            $duplicate = $business->inquiries()->where('sender_phone', $phone)
                ->where('duplicate_fingerprint', $fingerprint)
                ->where('created_at', '>=', now()->subDay())->latest()->first();

            return Inquiry::create([
                ...collect($data)->only(['sender_name', 'sender_phone', 'sender_email', 'subject', 'message', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'])->all(),
                'preferred_contact_method' => $data['preferred_contact_method'] ?? 'phone',
                'business_id' => $business->id,
                'user_id' => $request->user()?->id,
                'source' => 'microsite',
                'contact_type' => 'form',
                'source_url' => Str::limit((string) ($data['source_url'] ?? $request->fullUrl()), 1000, ''),
                'referrer_url' => Str::limit((string) $request->headers->get('referer'), 1000, ''),
                'consent_at' => !empty($data['consent']) ? now() : null,
                'duplicate_fingerprint' => $fingerprint,
                'duplicate_of_id' => $duplicate?->id,
                'is_duplicate' => (bool) $duplicate,
                'ip_address' => $request->ip(),
            ]);
        });
    }
}
