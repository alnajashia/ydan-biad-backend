<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\DTOs\CreateShipmentDTO;
use App\Features\Customers\Application\Services\CustomerService;
use App\Features\Customers\Application\UseCases\CreateCustomerShipmentUseCase;
use App\Features\Customers\Application\UseCases\VerifyShipmentReceiptUseCase;
use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Presentation\Http\Requests\StoreCustomerShipmentRequest;
use App\Features\Customers\Presentation\Http\Requests\VerifyShipmentReceiptRequest;
use App\Features\Customers\Presentation\Http\Resources\ShipmentResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerShipmentController extends Controller
{
    public function __construct(
        private readonly CustomerService $customerService,
        private readonly CreateCustomerShipmentUseCase $createShipment,
        private readonly VerifyShipmentReceiptUseCase $verifyReceipt,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $customer = $this->customerService->findOrCreateForUser($request->user()->id);
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('q')->trim()->toString();

        $baseQuery = Shipment::query()->where('customer_id', $customer->id);

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', ShipmentStatus::Pending)->count(),
            'with_pickup_courier' => (clone $baseQuery)->where('status', ShipmentStatus::WithPickupCourier)->count(),
            'in_transit' => (clone $baseQuery)->where('status', ShipmentStatus::InTransit)->count(),
            'at_branch' => (clone $baseQuery)->where('status', ShipmentStatus::AtBranch)->count(),
            'delivered' => (clone $baseQuery)->where('status', ShipmentStatus::Delivered)->count(),
        ];

        $query = (clone $baseQuery)
            ->with(['senderBranch', 'receiverBranch', 'schedule'])
            ->withCount('parcels')
            ->latest();

        if ($status !== '' && ShipmentStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if ($request->boolean('favorites_only')) {
            $query->where('is_favorite', true);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('tracking_number', 'like', "%{$search}%")
                    ->orWhere('recipient_phone', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => ShipmentResource::collection($paginator->items()),
            'counts' => $counts,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(StoreCustomerShipmentRequest $request): JsonResponse
    {
        $shipment = $this->createShipment->execute(
            $request->user(),
            CreateShipmentDTO::toDto($request->validated()),
        );

        return response()->json([
            'shipment' => new ShipmentResource($shipment),
            'message' => 'Shipment created successfully.',
        ], 201);
    }

    public function show(Request $request, int $shipment): JsonResponse
    {
        $customer = $this->customerService->findOrCreateForUser($request->user()->id);
        $model = Shipment::query()
            ->where('id', $shipment)
            ->where('customer_id', $customer->id)
            ->with(['parcels', 'schedule', 'trackingEvents', 'senderBranch', 'receiverBranch'])
            ->first();

        if ($model === null) {
            abort(404);
        }

        return response()->json(['shipment' => new ShipmentResource($model)]);
    }

    public function track(Request $request, string $trackingNumber): JsonResponse
    {
        $customer = $this->customerService->findOrCreateForUser($request->user()->id);
        $model = Shipment::query()
            ->where('tracking_number', $trackingNumber)
            ->where('customer_id', $customer->id)
            ->with(['parcels', 'schedule', 'trackingEvents', 'senderBranch', 'receiverBranch'])
            ->first();

        if ($model === null) {
            abort(404, 'Shipment not found.');
        }

        return response()->json(['shipment' => new ShipmentResource($model)]);
    }

    public function toggleFavorite(Request $request, int $shipment): JsonResponse
    {
        $customer = $this->customerService->findOrCreateForUser($request->user()->id);
        $model = Shipment::query()
            ->where('id', $shipment)
            ->where('customer_id', $customer->id)
            ->first();

        if ($model === null) {
            abort(404);
        }

        $model->update(['is_favorite' => ! $model->is_favorite]);

        return response()->json([
            'id' => $model->id,
            'is_favorite' => (bool) $model->is_favorite,
        ]);
    }

    public function verifyReceipt(VerifyShipmentReceiptRequest $request, int $shipment): JsonResponse
    {
        $customer = $this->customerService->findOrCreateForUser($request->user()->id);
        $model = Shipment::query()
            ->where('id', $shipment)
            ->where('customer_id', $customer->id)
            ->first();

        if ($model === null) {
            abort(404);
        }

        $outcome = $this->verifyReceipt->execute($model, $request->validated('code'), $request->user());

        return response()->json([
            'message' => 'Shipment receipt verified successfully.',
            'branch_confirmation_code' => $outcome['branch_confirmation_code'],
            'shipment' => new ShipmentResource($outcome['shipment']),
        ]);
    }
}
