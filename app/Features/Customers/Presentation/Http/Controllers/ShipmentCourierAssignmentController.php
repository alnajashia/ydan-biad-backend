<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\UseCases\AssignCourierUseCase;
use App\Features\Customers\Domain\Enums\CourierTaskKind;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Presentation\Http\Requests\AssignCourierRequest;
use App\Features\Customers\Presentation\Http\Resources\ShipmentResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Courier assignment for shipments, performed by admins or by employees
 * of the branch organizing the pickup / the delivery.
 */
class ShipmentCourierAssignmentController extends Controller
{
    public function __construct(
        private readonly AssignCourierUseCase $assignCourier,
    ) {}

    public function assignPickupCourier(AssignCourierRequest $request, int $shipment): JsonResponse
    {
        return $this->assign($request, $shipment, CourierTaskKind::Pickup);
    }

    public function assignDeliveryCourier(AssignCourierRequest $request, int $shipment): JsonResponse
    {
        return $this->assign($request, $shipment, CourierTaskKind::Delivery);
    }

    private function assign(AssignCourierRequest $request, int $shipmentId, CourierTaskKind $kind): JsonResponse
    {
        $model = Shipment::query()->find($shipmentId);

        if ($model === null) {
            abort(404);
        }

        $shipment = $this->assignCourier->execute(
            $request->user(),
            $model,
            $kind,
            (int) $request->validated('user_id'),
        );

        return response()->json([
            'message' => 'Courier assigned successfully.',
            'shipment' => new ShipmentResource($shipment),
        ]);
    }
}
