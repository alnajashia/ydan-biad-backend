<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\UseCases\ReviewParcelTypeRequestUseCase;
use App\Features\Customers\Domain\Enums\ParcelTypeRequestStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\ParcelTypeRequest;
use App\Features\Customers\Presentation\Http\Resources\ParcelTypeRequestResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminParcelTypeRequestController extends Controller
{
    public function __construct(
        private readonly ReviewParcelTypeRequestUseCase $review,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $status = ParcelTypeRequestStatus::tryFrom((string) $request->input('status'));
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        $query = ParcelTypeRequest::query()->with('customer.user')->latest();

        if ($status !== null) {
            $query->where('status', $status);
        }

        return ParcelTypeRequestResource::collection($query->paginate($perPage));
    }

    public function approve(int $requestId): JsonResponse
    {
        $parcelTypeRequest = $this->review->approve($requestId);

        return response()->json([
            'message' => 'Parcel type request approved and added to the catalog.',
            'parcel_type_request' => new ParcelTypeRequestResource($parcelTypeRequest),
        ]);
    }

    public function reject(int $requestId): JsonResponse
    {
        $parcelTypeRequest = $this->review->reject($requestId);

        return response()->json([
            'message' => 'Parcel type request rejected.',
            'parcel_type_request' => new ParcelTypeRequestResource($parcelTypeRequest),
        ]);
    }
}
