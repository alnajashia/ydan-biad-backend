<?php

namespace App\Features\Users\Application\UseCases;

use App\Features\Audit\Application\Services\ActivityLogger;
use App\Features\Users\Domain\ValueObjects\PhoneNumber;
use App\Features\Users\Infrastructure\Persistence\Models\PhoneVerification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pre-registration phone verification (step 2 of 2): check the code the
 * user received. A wrong code is a 422 and the user stays on the same
 * step; after 5 wrong attempts the code is locked until a new one is
 * requested. A correct code marks the phone verified and returns a
 * short-lived verification token the register endpoint accepts.
 */
class VerifyPhoneCodeUseCase
{
    public const MAX_ATTEMPTS = 5;

    public const TOKEN_TTL_SECONDS = 1800;

    public function __construct(
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @return array{verification_token: string, expires_in_seconds: int}
     */
    public function execute(PhoneNumber $phone, string $code): array
    {
        $record = PhoneVerification::query()->where('phone', $phone->value)->first();

        if ($record === null || $record->isCodeExpired()) {
            $this->activity->log(null, 'phone.code_verification_failed', null, [], [
                'phone' => $phone->value,
                'reason' => 'invalid_or_expired',
            ]);

            throw ValidationException::withMessages([
                'code' => ['Verification code is invalid or expired.'],
            ]);
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            $this->activity->log(null, 'phone.code_verification_failed', null, [], [
                'phone' => $phone->value,
                'reason' => 'too_many_attempts',
            ]);

            throw ValidationException::withMessages([
                'code' => ['Too many incorrect attempts. Please request a new code.'],
            ]);
        }

        if (! Hash::check($code, $record->code_hash)) {
            $record->increment('attempts');

            $this->activity->log(null, 'phone.code_verification_failed', null, [], [
                'phone' => $phone->value,
                'reason' => 'wrong_code',
                'attempts' => $record->attempts,
            ]);

            throw ValidationException::withMessages([
                'code' => ['The verification code is invalid.'],
            ]);
        }

        $token = Str::random(32);

        $record->update([
            'verified_at' => now(),
            'verification_token_hash' => Hash::make($token),
            'token_expires_at' => now()->addSeconds(self::TOKEN_TTL_SECONDS),
        ]);

        $this->activity->log(null, 'phone.code_verified', null, [], [
            'phone' => $phone->value,
        ]);

        return [
            'verification_token' => $token,
            'expires_in_seconds' => self::TOKEN_TTL_SECONDS,
        ];
    }
}
