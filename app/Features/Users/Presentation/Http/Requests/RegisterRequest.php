<?php

namespace App\Features\Users\Presentation\Http\Requests;

use App\Features\Users\Domain\Enums\Gender;
use App\Features\Users\Domain\Enums\IdentityType;
use App\Features\Users\Domain\ValueObjects\PhoneNumber;
use App\Features\Users\Presentation\Http\Rules\PhoneNumberRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge(['phone' => PhoneNumber::normalize((string) $this->input('phone'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255', Rule::unique('users', 'full_name')],
            'phone' => ['required', 'string', new PhoneNumberRule, Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'gender' => ['required', new Enum(Gender::class)],
            'identity_type' => ['required', new Enum(IdentityType::class)],
            'identity_number' => ['required', 'string', 'max:100', Rule::unique('users', 'identity_number')],
            'identity_front_image' => ['required', 'image', 'max:5120', 'mimes:png,jpg,jpeg,webp'],
            'identity_back_image' => ['required', 'image', 'max:5120', 'mimes:png,jpg,jpeg,webp'],
            'identity_expiry_date' => ['required', 'date'],
            // Phone verification token from POST /auth/phone/verify — the
            // phone must have been verified before registering.
            'phone_verification_token' => ['required', 'string', 'max:255'],
            // Normalized address: city/district by id (the district must
            // belong to the city) + the residence address text, stored as
            // the customer's current_address.
            'city_id' => ['nullable', 'integer', 'exists:cities,id', 'required_with:district_id'],
            'district_id' => ['nullable', 'integer', Rule::exists('districts', 'id')->where(
                fn ($query) => $query->where('city_id', $this->input('city_id')),
            )],
            'residence_address' => ['nullable', 'string', 'max:1000'],
            // Optional customer address fields from Flutter AddressScreen
            'city' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'current_address' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
