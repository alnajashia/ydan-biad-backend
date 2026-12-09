<?php

namespace App\Features\Users\Presentation\Http\Controllers;

use App\Features\Users\Application\UseCases\SendPhoneVerificationCodeUseCase;
use App\Features\Users\Application\UseCases\VerifyPhoneCodeUseCase;
use App\Features\Users\Domain\ValueObjects\PhoneNumber;
use App\Features\Users\Presentation\Http\Requests\SendPhoneCodeRequest;
use App\Features\Users\Presentation\Http\Requests\VerifyPhoneCodeRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Pre-registration phone verification (public, before any user exists):
 * request a code for a phone number, then verify it to receive the
 * token the register endpoint requires. The code itself is only stored
 * — nothing here sends an SMS.
 */
class PhoneVerificationController extends Controller
{
    public function __construct(
        private readonly SendPhoneVerificationCodeUseCase $sendCode,
        private readonly VerifyPhoneCodeUseCase $verifyCode,
    ) {}

    public function sendCode(SendPhoneCodeRequest $request): JsonResponse
    {
        $result = $this->sendCode->execute(
            PhoneNumber::fromString($request->validated('phone')),
        );

        return response()->json([
            'message' => 'Verification code stored. It will be delivered by SMS.',
            ...$result,
        ]);
    }

    public function verifyCode(VerifyPhoneCodeRequest $request): JsonResponse
    {
        $result = $this->verifyCode->execute(
            PhoneNumber::fromString($request->validated('phone')),
            $request->validated('code'),
        );

        return response()->json([
            'message' => 'Phone verified successfully.',
            ...$result,
        ]);
    }
}
