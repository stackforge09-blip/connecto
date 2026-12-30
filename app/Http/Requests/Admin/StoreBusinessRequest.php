<?php

namespace App\Http\Requests\Admin;

use App\Models\City;
use App\Rules\IndianMobileNumber;
use App\Support\IndianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin-dashboard') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('new_owner_email'))) {
            $this->merge(['new_owner_email' => strtolower(trim($this->input('new_owner_email')))]);
        }
        if (is_string($this->input('primary_phone')) && IndianPhone::isValid($this->input('primary_phone'))) {
            $this->merge(['primary_phone' => IndianPhone::normalize($this->input('primary_phone'))]);
        }
        if (is_string($this->input('new_owner_phone')) && IndianPhone::isValid($this->input('new_owner_phone'))) {
            $this->merge(['new_owner_phone' => IndianPhone::normalize($this->input('new_owner_phone'))]);
        }
    }

    public function rules(): array
    {
        return [
            'owner_mode' => ['required', Rule::in(['existing', 'new'])],
            'owner_id' => ['required_if:owner_mode,existing', 'nullable', 'integer', Rule::exists('users', 'id')->where(fn ($query) => $query->where('status', 'active'))],
            'new_owner_name' => ['required_if:owner_mode,new', 'nullable', 'string', 'min:2', 'max:120'],
            'new_owner_email' => ['required_if:owner_mode,new', 'nullable', 'email:rfc', 'max:191', 'unique:users,email'],
            'new_owner_phone' => ['required_if:owner_mode,new', 'nullable', 'string', new IndianMobileNumber(), 'unique:users,phone'],
            'name' => ['required', 'string', 'min:3', 'max:180'],
            'primary_category_id' => ['required', 'integer', 'exists:categories,id'],
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:180'],
            'pincode' => ['required', 'regex:/^[1-9]\d{5}$/'],
            'primary_phone' => ['required', 'string', new IndianMobileNumber()],
            'whatsapp_number' => ['nullable', 'string', new IndianMobileNumber()],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'average_rating' => ['nullable', 'numeric', 'between:0,5'],
            'verification_status' => ['required', Rule::in(['unverified', 'pending', 'verified'])],
            'business_hours' => ['nullable', 'array'],
            'business_hours.*' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($this->filled(['state_id', 'city_id'])) {
                $city = City::query()->find($this->integer('city_id'));
                if ($city && (int) $city->state_id !== $this->integer('state_id')) {
                    $validator->errors()->add('city_id', 'The selected city does not belong to the selected state.');
                }
            }
        });
    }
}
