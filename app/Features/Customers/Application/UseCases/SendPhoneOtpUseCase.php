<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Infrastructure\Persistence\Models\SmsMessage;
use App\Features\Users\Infrastructure\Persistence\Models\PhoneVerification;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SendPhoneOtpUseCase
{
    /**
     * Generate a 6-digit OTP, store its hash with a 10-minute TTL in the
     * shared phone_verifications table (keyed by phone — the same table
     * the pre-registration flow uses), and return metadata for delivery.
     *
     * @return array{expires_at: string, debug_code?: string}
     */
    public function execute(int $userId): array
    {
        $userPhone = User::query()->find($userId)?->phone;

        if ($userPhone === null || $userPhone === '') {
            throw ValidationException::withMessages([
                'phone' => ['This user has no phone number.'],
            ]);
        }

        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = now();
        $expiresAt = $now->copy()->addMinutes(10);

        // One transaction: the code row and its queued SMS row land
        // together or not at all (storage only — never sent here).
        DB::transaction(function () use ($userPhone, $plainCode, $expiresAt, $now, $userId): void {
            $record = PhoneVerification::query()->firstOrNew(['phone' => $userPhone]);
            $record->fill([
                'code_hash' => Hash::make($plainCode),
                'expires_at' => $expiresAt,
                'last_sent_at' => $now,
                'attempts' => 0,
            ]);
            $record->save();

            SmsMessage::create([
                'recipient_phone' => $userPhone,
                'body' => "رمز التحقق لرقم هاتفك في يداً بيد هو: {$plainCode}",
                'purpose' => 'customer_phone_otp',
                'user_id' => $userId,
                'status' => 'queued',
            ]);
        });

        $result = ['expires_at' => $expiresAt->toAtomString()];

        if (config('app.debug') || app()->environment(['local', 'testing'])) {
            $result['debug_code'] = $plainCode;
        }

        return $result;
    }
}
