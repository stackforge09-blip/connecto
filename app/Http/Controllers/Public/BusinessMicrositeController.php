<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Enums\ContactEventType;
use App\Http\Requests\StoreInquiryRequest;
use App\Models\ContactEvent;
use App\Models\Business;
use App\Models\Inquiry;
use App\Services\InquiryService;
use App\Services\UpiQrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BusinessMicrositeController extends Controller
{
    public function card(string $slug): Response
    {
        $business = $this->business($slug); $lines = ['BEGIN:VCARD', 'VERSION:3.0', 'FN:'.$this->escape($business->name), 'ORG:'.$this->escape($business->name), 'TEL;TYPE=WORK,VOICE:'.$business->primary_phone, 'EMAIL:'.$business->email, 'URL:'.route('business.public.show', $business->microsite_slug ?: $business->slug), 'ADR;TYPE=WORK:;;'.$this->escape($business->address_line_1).';'.$this->escape($business->city?->name).';'.$this->escape($business->state?->name).';'.$business->pincode.';India', 'NOTE:'.str_replace(["\r", "\n"], ' ', $business->description ?: ''), 'END:VCARD'];
        return response(implode("\r\n", $lines), 200, ['Content-Type' => 'text/vcard; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="'.str($business->name)->slug().'.vcf"']);
    }

    public function inquiry(StoreInquiryRequest $request, string $slug, InquiryService $inquiries): RedirectResponse
    {
        $business = $this->business($slug);
        abort_unless($business->hasValidPaidEntitlement(), 403, 'Inquiry capture requires an active Premium subscription.');

        if ($request->filled('website')) {
            return back()->with('status', 'Your inquiry has been sent to the business.');
        }

        $inquiries->create($business, $request->validated(), $request);
        return back()->with('status', 'Your inquiry has been sent to the business.');
    }

    public function contact(Request $request, string $slug, string $type): RedirectResponse
    {
        $business = $this->business($slug);
        abort_unless(in_array($type, [ContactEventType::Call->value, ContactEventType::WhatsApp->value], true), 404);

        ContactEvent::create([
            'business_id' => $business->id,
            'user_id' => $request->user()?->id,
            'type' => $type,
            'source_url' => $request->input('source_url') ?: $request->headers->get('referer'),
            'referrer_url' => $request->headers->get('referer'),
            'utm_source' => $request->input('utm_source'),
            'utm_medium' => $request->input('utm_medium'),
            'utm_campaign' => $request->input('utm_campaign'),
            'utm_term' => $request->input('utm_term'),
            'utm_content' => $request->input('utm_content'),
            'created_at' => now(),
        ]);

        if ($type === ContactEventType::Call->value) {
            return redirect()->away('tel:'.preg_replace('/\D+/', '', (string) $business->primary_phone));
        }

        $number = preg_replace('/\D+/', '', (string) ($business->whatsapp_number ?: $business->primary_phone));
        $message = trim((string) $request->input('message', ''));
        $target = 'https://wa.me/'.$number.($message !== '' ? '?text='.rawurlencode($message) : '');

        return redirect()->away($target);
    }

    private function business(string $slug): Business { return Business::with(['primaryCategory', 'city', 'state', 'locality'])->where('status', 'published')->where(fn ($q) => $q->where('slug', $slug)->orWhere('microsite_slug', $slug))->firstOrFail(); }
    private function escape(?string $value): string { return addcslashes((string) $value, "\\,;\n\r"); }
}
