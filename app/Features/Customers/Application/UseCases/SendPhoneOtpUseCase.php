<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Domain\Repositories\CustomerRepositoryInterface;
use Illuminate\Support\Facades\Hash;

class SendPhoneOtpUseCase
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
    ) {}

    /**
     * Generate a 6-digit OTP, store its hash with a 10-minute TTL on the
     * customer profile, and return metadata for delivery.
     *
     * @return array{expires_at: string, debug_code?: string}
     */
    public function execute(int $userId): array
    {
        $customer = $this->customers->findOrCreateForUser($userId);
        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = now();
        $expiresAt = $now->copy()->addMinutes(10);

        $this->customers->update($customer->id, [
            'phone_verification_code' => Hash::make($plainCode),
            'verification_code_sent_at' => $now,
            'verification_code_expires_at' => $expiresAt,
        ]);

        $result = ['expires_at' => $expiresAt->toAtomString()];

        if (config('app.debug') || app()->environment(['local', 'testing'])) {
            $result['debug_code'] = $plainCode;
        }

        return $result;
    }
}
