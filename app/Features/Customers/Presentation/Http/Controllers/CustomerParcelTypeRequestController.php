<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\UseCases\RequestParcelTypeUseCase;
use App\Features\Customers\Presentation\Http\Requests\StoreParcelTypeRequestRequest;
use App\Features\Customers\Presentation\Http\Resources\ParcelTypeRequestResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class CustomerParcelTypeRequestController extends Controller
{
    public function __construct(
        private readonly RequestParcelTypeUseCase $requestParcelType,
    ) {}

    public function store(StoreParcelTypeRequestRequest $request): JsonResponse
    {
        $parcelTypeRequest = $this->requestParcelType->execute(
            $request->user(),
            $request->validated('requested_name'),
            $request->validated('description'),
        );

        return response()->json([
            'parcel_type_request' => new ParcelTypeRequestResource($parcelTypeRequest),
        ], 201);
    }
}
