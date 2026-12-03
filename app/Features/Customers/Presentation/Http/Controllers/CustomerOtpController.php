<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\UseCases\SendPhoneOtpUseCase;
use App\Features\Customers\Application\UseCases\VerifyPhoneOtpUseCase;
use App\Features\Customers\Presentation\Http\Requests\VerifyPhoneOtpRequest;
use App\Features\Customers\Presentation\Http\Resources\CustomerResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerOtpController extends Controller
{
    public function __construct(
        private readonly SendPhoneOtpUseCase $sendPhoneOtp,
        private readonly VerifyPhoneOtpUseCase $verifyPhoneOtp,
    ) {}

    public function send(Request $request): JsonResponse
    {
        $result = $this->sendPhoneOtp->execute($request->user()->id);

        return response()->json([
            'message' => 'Verification code sent.',
            ...$result,
        ]);
    }

    public function verify(VerifyPhoneOtpRequest $request): JsonResponse
    {
        $customer = $this->verifyPhoneOtp->execute(
            $request->user()->id,
            $request->validated('code'),
        );

        return response()->json([
            'message' => 'Phone verified successfully.',
            'customer' => new CustomerResource($customer),
        ]);
    }
}
