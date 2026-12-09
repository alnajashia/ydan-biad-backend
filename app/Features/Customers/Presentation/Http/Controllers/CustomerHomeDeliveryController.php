<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\Services\CustomerService;
use App\Features\Customers\Application\UseCases\CancelHomeDeliveryUseCase;
use App\Features\Customers\Application\UseCases\RequestHomeDeliveryUseCase;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Presentation\Http\Requests\RequestHomeDeliveryRequest;
use App\Features\Customers\Presentation\Http\Resources\ShipmentResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The customer's «توصيل للمنزل» actions on their own shipments: request
 * home delivery once the shipment reaches the destination branch, and
 * cancel the request while the shipment is still waiting there.
 * Ownership scoping mirrors CustomerShipmentController — another
 * customer's shipment is a 404.
 */
class CustomerHomeDeliveryController extends Controller
{
    public function __construct(
        private readonly CustomerService $customerService,
        private readonly RequestHomeDeliveryUseCase $requestHomeDelivery,
        private readonly CancelHomeDeliveryUseCase $cancelHomeDelivery,
    ) {}

    public function request(RequestHomeDeliveryRequest $request, int $shipment): JsonResponse
    {
        $model = $this->findOwnShipment($request->user()->id, $shipment);

        $updated = $this->requestHomeDelivery->execute($model, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Home delivery requested successfully.',
            'shipment' => new ShipmentResource($updated),
        ]);
    }

    public function cancel(Request $request, int $shipment): JsonResponse
    {
        $model = $this->findOwnShipment($request->user()->id, $shipment);

        $updated = $this->cancelHomeDelivery->execute($model, $request->user());

        return response()->json([
            'message' => 'Home delivery request cancelled successfully.',
            'shipment' => new ShipmentResource($updated),
        ]);
    }

    private function findOwnShipment(int $userId, int $shipmentId): Shipment
    {
        $customer = $this->customerService->findOrCreateForUser($userId);

        $model = Shipment::query()
            ->where('id', $shipmentId)
            ->where('customer_id', $customer->id)
            ->with(['receiverBranch'])
            ->first();

        if ($model === null) {
            abort(404);
        }

        return $model;
    }
}
