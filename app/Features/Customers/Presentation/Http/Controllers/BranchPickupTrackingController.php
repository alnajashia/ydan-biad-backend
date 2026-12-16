<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\UseCases\ListBranchPickupTrackingUseCase;
use App\Features\Customers\Presentation\Http\Resources\ShipmentResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/branch-manager/pickup-tracking — shipments the actor's
 * branch claimed for pickup or already received, with courier,
 * sender/recipient and status details. Supports ?status=.
 */
class BranchPickupTrackingController extends Controller
{
    public function __construct(
        private readonly ListBranchPickupTrackingUseCase $listTracking,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $shipments = $this->listTracking->execute(
            $request->user(),
            $request->query('status'),
        );

        return response()->json([
            'shipments' => ShipmentResource::collection($shipments),
        ]);
    }
}
