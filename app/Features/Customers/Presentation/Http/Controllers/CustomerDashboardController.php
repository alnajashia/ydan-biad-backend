<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Application\Services\CustomerService;
use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\CustomerNotification;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Presentation\Http\Resources\CustomerResource;
use App\Features\Customers\Presentation\Http\Resources\ShipmentResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerDashboardController extends Controller
{
    public function __construct(
        private readonly CustomerService $customerService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $customer = $this->customerService->findOrCreateForUser($user->id);

        $baseQuery = Shipment::query()->where('customer_id', $customer->id);

        $counts = [
            'awaiting_pickup' => (clone $baseQuery)->where('status', ShipmentStatus::AwaitingPickup)->count(),
            'to_source_branch' => (clone $baseQuery)->where('status', ShipmentStatus::ToSourceBranch)->count(),
            'at_source_branch' => (clone $baseQuery)->where('status', ShipmentStatus::AtSourceBranch)->count(),
            'in_transit' => (clone $baseQuery)->where('status', ShipmentStatus::InTransit)->count(),
            'at_destination_branch' => (clone $baseQuery)->where('status', ShipmentStatus::AtDestinationBranch)->count(),
            'out_for_delivery' => (clone $baseQuery)->where('status', ShipmentStatus::OutForDelivery)->count(),
            'delivered' => (clone $baseQuery)->where('status', ShipmentStatus::Delivered)->count(),
            'cancelled' => (clone $baseQuery)->where('status', ShipmentStatus::Cancelled)->count(),
            'on_hold' => (clone $baseQuery)->where('status', ShipmentStatus::OnHold)->count(),
            'total' => (clone $baseQuery)->count(),
        ];

        $latestShipments = (clone $baseQuery)
            ->with(['senderBranch', 'receiverBranch'])
            ->withCount('parcels')
            ->latest()
            ->limit(5)
            ->get();

        $unreadNotifications = CustomerNotification::query()
            ->where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'customer' => new CustomerResource($customer),
            'stats' => $counts,
            'unread_notifications' => $unreadNotifications,
            'latest_shipments' => ShipmentResource::collection($latestShipments),
        ]);
    }
}
