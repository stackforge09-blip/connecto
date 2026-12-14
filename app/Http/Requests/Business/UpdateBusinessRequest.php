<?php

namespace App\Http\Requests\Business;

use App\Models\Business;
use App\Rules\IndianMobileNumber;
use App\Support\IndianPhone;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        $business = $this->route('business');

        return $business instanceof Business
            && ($this->user()?->can('update', $business) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('primary_phone');

        if (is_string($phone) && IndianPhone::isValid($phone)) {
            $this->merge(['primary_phone' => IndianPhone::normalize($phone)]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:180'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'primary_category_id' => ['required', 'integer', 'exists:categories,id'],
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'primary_phone' => ['required', 'string', new IndianMobileNumber()],
            'address_line_1' => ['required', 'string', 'max:255'],
            'pincode' => ['required', 'regex:/^[1-9]\d{5}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'pincode.regex' => 'Please enter a valid 6-digit Indian PIN code.',
        ];
    }
}
