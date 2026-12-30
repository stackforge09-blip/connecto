<?php

namespace App\Http\Requests\Business;

use App\Rules\IndianMobileNumber;
use App\Support\IndianPhone;
use Illuminate\Foundation\Http\FormRequest;

class OnboardingStepRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->isBusinessOwner() === true; }

    protected function prepareForValidation(): void
    {
        foreach (['owner_phone', 'primary_phone', 'whatsapp_number'] as $field) {
            if (is_string($this->input($field)) && IndianPhone::isValid($this->input($field))) {
                $this->merge([$field => IndianPhone::normalize($this->input($field))]);
            }
        }
        if (is_string($this->input('business_hours_json')) && trim($this->input('business_hours_json')) !== '') {
            $hours = json_decode($this->input('business_hours_json'), true);
            if (is_array($hours)) $this->merge(['business_hours' => $hours]);
        }
    }

    public function rules(): array
    {
        return match ((int) $this->route('step')) {
            1 => ['owner_name' => ['required', 'string', 'min:2', 'max:120'], 'owner_email' => ['required', 'email', 'max:180'], 'owner_phone' => ['required', 'string', new IndianMobileNumber()]],
            2 => ['name' => ['required', 'string', 'min:3', 'max:180'], 'tagline' => ['nullable', 'string', 'max:255'], 'description' => ['required', 'string', 'min:30', 'max:4000'], 'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], 'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']],
            3 => ['primary_category_id' => ['required', 'integer', 'exists:categories,id'], 'additional_category_ids' => ['nullable', 'array'], 'additional_category_ids.*' => ['integer', 'exists:categories,id']],
            4 => ['state_id' => ['required', 'integer', 'exists:states,id'], 'city_id' => ['required', 'integer', 'exists:cities,id'], 'locality_id' => ['nullable', 'integer', 'exists:localities,id'], 'pincode' => ['required', 'regex:/^[1-9]\d{5}$/'], 'address_line_1' => ['required', 'string', 'max:255'], 'address_line_2' => ['nullable', 'string', 'max:255'], 'landmark' => ['nullable', 'string', 'max:180'], 'latitude' => ['nullable', 'numeric', 'between:-90,90'], 'longitude' => ['nullable', 'numeric', 'between:-180,180']],
            5 => ['primary_phone' => ['required', 'string', new IndianMobileNumber()], 'whatsapp_number' => ['nullable', 'string', new IndianMobileNumber()], 'email' => ['nullable', 'email', 'max:180'], 'website_url' => ['nullable', 'url', 'max:255'], 'business_hours' => ['nullable', 'array'], 'business_hours_json' => ['nullable', 'string', 'max:4000']],
            6 => ['plan_code' => ['required', 'in:free,premium_annual'], 'microsite_slug' => ['nullable', 'alpha_dash', 'min:3', 'max:100'], 'upi_id' => ['nullable', 'string', 'max:120'], 'upi_display_name' => ['nullable', 'string', 'max:120'], 'digital_card_enabled' => ['nullable', 'boolean']],
            default => [],
        };
    }

    public function messages(): array { return ['pincode.regex' => 'Please enter a valid 6-digit Indian PIN code.']; }
}
