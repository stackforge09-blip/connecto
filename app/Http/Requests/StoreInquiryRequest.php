<?php

namespace App\Http\Requests;

use App\Rules\IndianMobileNumber;
use Illuminate\Foundation\Http\FormRequest;

class StoreInquiryRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $this->merge(['sender_phone' => preg_replace('/\s+/', '', (string) $this->input('sender_phone'))]);
    }

    public function rules(): array
    {
        return [
            'sender_name' => ['required', 'string', 'max:120'],
            'sender_phone' => ['required', 'string', new IndianMobileNumber()],
            'sender_email' => ['nullable', 'email', 'max:150'],
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:3000'],
            'preferred_contact_method' => ['nullable', 'in:phone,whatsapp,email'],
            'consent' => ['sometimes', 'accepted'],
            'website' => ['nullable', 'max:0'],
            'source_url' => ['nullable', 'url', 'max:1000'],
            'utm_source' => ['nullable', 'string', 'max:100'],
            'utm_medium' => ['nullable', 'string', 'max:100'],
            'utm_campaign' => ['nullable', 'string', 'max:150'],
            'utm_term' => ['nullable', 'string', 'max:150'],
            'utm_content' => ['nullable', 'string', 'max:150'],
        ];
    }
}
