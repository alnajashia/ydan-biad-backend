<?php

namespace App\Features\Users\Presentation\Http\Requests;

use App\Features\Users\Domain\Enums\Gender;
use App\Features\Users\Domain\Enums\IdentityType;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Domain\Enums\UserStatus;
use App\Features\Users\Domain\ValueObjects\PhoneNumber;
use App\Features\Users\Presentation\Http\Rules\IdentityImageRule;
use App\Features\Users\Presentation\Http\Rules\PhoneNumberRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateUserRequest extends FormRequest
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
        $userId = $this->route('user');

        return [
            'full_name' => ['sometimes', 'string', 'max:255', Rule::unique('users', 'full_name')->ignore($userId)],
            'phone' => ['sometimes', 'string', new PhoneNumberRule, Rule::unique('users', 'phone')->ignore($userId)],
            'password' => ['sometimes', 'string', 'min:8'],
            'gender' => ['nullable', new Enum(Gender::class)],
            'status' => ['nullable', new Enum(UserStatus::class)],
            'identity_type' => ['nullable', new Enum(IdentityType::class)],
            'identity_number' => ['nullable', 'string', 'max:100', Rule::unique('users', 'identity_number')->ignore($userId)],
            'identity_front_image' => ['nullable', new IdentityImageRule],
            'identity_back_image' => ['nullable', new IdentityImageRule],
            'identity_expiry_date' => ['nullable', 'date'],
            'account_verified_at' => ['nullable', 'date'],
            'role' => ['nullable', new Enum(UserRole::class)],
        ];
    }
}
