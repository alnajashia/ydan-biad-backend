<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\UseCases\CancelShipmentUseCase;
use App\Features\Customers\Application\UseCases\HoldShipmentUseCase;
use App\Features\Customers\Application\UseCases\ResumeShipmentUseCase;
use App\Features\Customers\Application\UseCases\UncancelShipmentUseCase;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Presentation\Http\Resources\ShipmentResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Management actions on a shipment's status: cancel (ملغاة),
 * un-cancel, hold (معلقة) and resume. Admin-only (route group);
 * the sender has his own cancel/un-cancel endpoints.
 */
class AdminShipmentController extends Controller
{
    public function __construct(
        private readonly CancelShipmentUseCase $cancelShipment,
        private readonly HoldShipmentUseCase $holdShipment,
        private readonly ResumeShipmentUseCase $resumeShipment,
        private readonly UncancelShipmentUseCase $uncancelShipment,
    ) {}

    public function cancel(Request $request, int $shipment): JsonResponse
    {
        $updated = $this->cancelShipment->execute($request->user(), $this->find($shipment));

        return response()->json([
            'message' => 'Shipment cancelled.',
            'shipment' => new ShipmentResource($updated),
        ]);
    }

    public function hold(Request $request, int $shipment): JsonResponse
    {
        $updated = $this->holdShipment->execute($request->user(), $this->find($shipment));

        return response()->json([
            'message' => 'Shipment put on hold.',
            'shipment' => new ShipmentResource($updated),
        ]);
    }

    public function resume(Request $request, int $shipment): JsonResponse
    {
        $updated = $this->resumeShipment->execute($request->user(), $this->find($shipment));

        return response()->json([
            'message' => 'Shipment hold lifted.',
            'shipment' => new ShipmentResource($updated),
        ]);
    }

    public function uncancel(Request $request, int $shipment): JsonResponse
    {
        $updated = $this->uncancelShipment->execute($request->user(), $this->find($shipment));

        return response()->json([
            'message' => 'Shipment cancellation undone.',
            'shipment' => new ShipmentResource($updated),
        ]);
    }

    private function find(int $shipment): Shipment
    {
        $model = Shipment::query()->find($shipment);

        if ($model === null) {
            abort(404);
        }

        return $model;
    }
}
