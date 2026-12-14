<?php

namespace App\Http\Requests\Account;

use App\Rules\IndianMobileNumber;
use App\Support\IndianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        $this->merge([
            'email' => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
            'phone' => is_string($phone) && IndianPhone::isValid($phone)
                ? IndianPhone::normalize($phone)
                : $phone,
        ]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:191',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => [
                'required',
                'string',
                new IndianMobileNumber(),
                Rule::unique('users', 'phone')->ignore($userId),
            ],
        ];
    }
}
