<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Domain\Entities\CustomerEntity;
use App\Features\Customers\Domain\Repositories\CustomerRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class VerifyPhoneOtpUseCase
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
    ) {}

    public function execute(int $userId, string $code): CustomerEntity
    {
        $customer = $this->customers->findByUserId($userId);

        if ($customer === null || ! $customer->hasActiveOtp()) {
            throw ValidationException::withMessages([
                'code' => ['Verification code is expired or not requested.'],
            ]);
        }

        if (! Hash::check($code, (string) $customer->phoneVerificationCode)) {
            throw ValidationException::withMessages([
                'code' => ['The verification code is invalid.'],
            ]);
        }

        return $this->customers->update($customer->id, [
            'phone_verification_code' => null,
            'phone_verified_at' => now(),
            'verification_code_expires_at' => null,
        ]);
    }
}
