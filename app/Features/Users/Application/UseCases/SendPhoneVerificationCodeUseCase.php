<?php

namespace App\Features\Users\Application\UseCases;

use App\Features\Customers\Infrastructure\Persistence\Models\SmsMessage;
use App\Features\Audit\Application\Services\ActivityLogger;
use App\Features\Users\Domain\ValueObjects\PhoneNumber;
use App\Features\Users\Infrastructure\Persistence\Models\PhoneVerification;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Pre-registration phone verification (step 1 of 2): issue a 6-digit
 * code for a phone number and store it. The code is NEVER sent anywhere
 * by this system — sending is a separate, later step; this only stores
 * the code so a future SMS step can deliver it.
 *
 * A new code may be requested only once every 15 minutes (the 422
 * carries retry_after_seconds); the code itself is valid for 15 minutes.
 */
class SendPhoneVerificationCodeUseCase
{
    public const RESEND_INTERVAL_SECONDS = 900;

    public const CODE_TTL_SECONDS = 900;

    public function __construct(
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @return array{retry_after_seconds: int, expires_in_seconds: int}
     */
    public function execute(PhoneNumber $phone): array
    {
        if (User::query()->where('phone', $phone->value)->exists()) {
            $this->activity->log(null, 'phone.code_send_failed', null, [], [
                'phone' => $phone->value,
                'reason' => 'already_registered',
            ]);

            throw ValidationException::withMessages([
                'phone' => ['This phone number is already registered.'],
            ]);
        }

        $record = PhoneVerification::query()->firstOrNew(['phone' => $phone->value]);

        if ($record->exists && $record->last_sent_at !== null) {
            $retryAfter = self::RESEND_INTERVAL_SECONDS - (int) $record->last_sent_at->diffInSeconds(now());

            if ($retryAfter > 0) {
                $this->activity->log(null, 'phone.code_send_failed', null, [], [
                    'phone' => $phone->value,
                    'reason' => 'resend_too_soon',
                    'retry_after_seconds' => $retryAfter,
                ]);

                $exception = ValidationException::withMessages([
                    'phone' => ['Please wait before requesting a new code.'],
                ]);
                $exception->response = response()->json([
                    'message' => 'Please wait before requesting a new code.',
                    'errors' => ['phone' => ['Please wait before requesting a new code.']],
                    'retry_after_seconds' => $retryAfter,
                ], 422);

                throw $exception;
            }
        }

        $code = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        $record->fill([
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addSeconds(self::CODE_TTL_SECONDS),
            'last_sent_at' => now(),
            'attempts' => 0,
            'verified_at' => null,
            'verification_token_hash' => null,
            'token_expires_at' => null,
        ]);
        $record->save();

        SmsMessage::create([
            'recipient_phone' => $phone->value,
            'body' => "رمز التحقق لحسابك في يداً بيد هو: {$code}",
            'purpose' => 'phone_verification',
            'status' => 'queued',
        ]);

        $this->activity->log(null, 'phone.code_sent', null, [], [
            'phone' => $phone->value,
        ]);

        return [
            'retry_after_seconds' => 0,
            'expires_in_seconds' => self::CODE_TTL_SECONDS,
        ];
    }
}
