<?php

namespace App\Http\Requests\Auth;

use App\Models\Role;
use App\Rules\IndianMobileNumber;
use App\Support\IndianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:191', 'unique:users,email'],
            'phone' => ['required', 'string', new IndianMobileNumber(), 'unique:users,phone'],
            'role' => ['required', 'string', Rule::in([Role::PUBLIC_VISITOR, Role::BUSINESS_OWNER])],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.unique' => 'This Indian mobile number is already registered with another account.',
            'role.in' => 'Registration is restricted to Public Visitor or Business Owner accounts.',
        ];
    }
}
