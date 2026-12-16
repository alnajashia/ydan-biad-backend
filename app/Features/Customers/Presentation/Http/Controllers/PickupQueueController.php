<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\UseCases\ListPickupQueueUseCase;
use App\Features\Customers\Presentation\Http\Resources\ShipmentResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Branch-manager pickup queue: shipments awaiting a pickup courier
 * that the actor's branch may claim (see ListPickupQueueUseCase).
 * Claiming happens through POST /shipments/{id}/assign-pickup-courier.
 */
class PickupQueueController extends Controller
{
    public function __construct(
        private readonly ListPickupQueueUseCase $listPickupQueue,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $shipments = $this->listPickupQueue->execute($request->user());

        return response()->json([
            'shipments' => ShipmentResource::collection($shipments),
        ]);
    }
}
